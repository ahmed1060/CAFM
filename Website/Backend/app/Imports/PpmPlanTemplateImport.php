<?php

namespace App\Imports;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceClassEnum;
use App\Imports\Concerns\ImportsRowRange;
use App\Imports\Concerns\ReadsImportSpreadsheet;
use App\Models\Asset;
use App\Models\Checklist;
use App\Models\Department;
use App\Models\PpmPlan;
use App\Models\User;
use App\Rules\FitsPpmCycle;
use App\Services\PpmPlanService;
use App\Support\ActiveExists;
use App\Support\AssetCategoryHierarchy;
use App\Support\PpmPlanDepartment;
use App\Support\PpmPlanSiteLinks;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PpmPlanTemplateImport
{
    use ImportsRowRange;
    use ReadsImportSpreadsheet;

    /** Template columns: A=Plan Number, B=Name EN, C=Name AR, D=Frequency, E=Status, F=Start Date, G=Asset Serial Number, H=Checklist ID/IDs, I=Service Class, J=Due Within Days, K=Department (P1-32). Site ID from form data only.
     *  V7 / CAFM Industrial (S6): L=Every (running hours), M=Calendar every N x Frequency, N=Last done date, O=Last done hours (of the row's asset).
     *  Merge #9: Department stays in K, so the machine columns moved from K-N to L-O. */
    private const SHEET_NAME = 'PPM Plans';

    /**
     * Column indices that contain dates (Excel serial).
     *
     * After template update:
     * A=Plan Number, B=Name EN, C=Name AR, D=Frequency (label), E=Status (label),
     * F=Start Date (stored as start_date; also used to compute next_due), G=Asset Serial Number (text), H=Checklist ID or checklist label ("ID - EN | AR"),
     * I=Service Class, J=Due Within Days (optional, 1 up to the plan's cycle).
     */
    private const DATE_COLUMNS = [5, 13]; // F (Start Date), N (Last done date; merge #9)

    /**
     * Maps lowercased frequency/status labels to their enum values.
     *
     * @var array<string, int>
     */
    private array $frequencyLabelMap;

    /**
     * @var array<string, int>
     */
    private array $statusLabelMap;

    /**
     * @var array<string, int>
     */
    private array $serviceClassLabelMap;

    public function __construct(
        private PpmPlanService $ppmPlanService
    ) {
        $this->frequencyLabelMap = $this->buildLabelMap(FrequencyEnum::labels());
        $this->statusLabelMap = $this->buildLabelMap(PpmPlanStatusEnum::labels());
        $this->serviceClassLabelMap = $this->buildLabelMap(ServiceClassEnum::labels());
    }

    /**
     * Import PPM plans from the uploaded template file.
     *
     * @param  string $filePath
     * @param  array{site_id: int} $options
     * @return array{created: array<int, array{id: int, plan_number: string, row: int}>, errors: array<int, array{row: int, message: string}>}
     */
    public function import(string $filePath, array $options = [], ?int $chunkStartRow = null, ?int $chunkEndRow = null): array
    {
        $spreadsheet = $this->loadSpreadsheetRows($filePath, self::SHEET_NAME, $chunkStartRow, $chunkEndRow);
        $sheet = $spreadsheet->getSheetByName(self::SHEET_NAME) ?? $spreadsheet->getActiveSheet();

        $created = [];
        $errors = [];
        $highestRow = $sheet->getHighestDataRow();
        [$fromRow, $toRow] = $this->rowLoopBounds($highestRow, 2, $chunkStartRow, $chunkEndRow);

        for ($row = $fromRow; $row <= $toRow; $row++) {
            $rowData = $this->readRow($sheet, $row);
            if ($this->isEmptyRow($rowData)) {
                continue;
            }
            if ($this->rowAlreadyImported($options, $row, PpmPlan::class, $created)) {
                continue;
            }

            $assetId = null; // V7 S6: the row's asset, for its last done values
            $mapped = $this->mapRowToPlanData($rowData);
            $assetSerialNumber = $mapped['asset_serial_number'] ?? null;
            unset($mapped['asset_serial_number']);
            $checklistIds = $mapped['checklist_ids'] ?? [];
            unset($mapped['checklist_ids']);
            $lastDone = ['date' => $mapped['last_done_date'] ?? null, 'hours' => $mapped['last_done_hours'] ?? null];
            unset($mapped['last_done_date'], $mapped['last_done_hours']);

            $departmentLabel = $mapped['department'] ?? null;
            unset($mapped['department']);

            $unreadableStart = $mapped['start_date_unreadable'] ?? null;
            unset($mapped['start_date_unreadable']);
            if ($unreadableStart !== null) {
                $errors[] = [
                    'row' => $row,
                    'message' => "The start date (column F) \"{$unreadableStart}\" is not a date.",
                ];

                continue;
            }

            $data = $mapped;
            if (isset($options['site_id'])) {
                $data['site_id'] = $options['site_id'];
            }

            $validator = Validator::make($data, $this->validationRules(), ['start_date.required_if' => 'An active plan needs a start date (column F).']);
            if ($validator->fails()) {
                $errors[] = [
                    'row' => $row,
                    'message' => implode(' ', $validator->errors()->all()),
                ];

                continue;
            }

            // P1-32 (B3): column K names a department the upload site offers.
            $departmentId = $this->resolveDepartmentId($departmentLabel, (int) $data['site_id']);
            $actor = isset($options['actor_id']) ? User::query()->find((int) $options['actor_id']) : null;
            $departmentProblems = $departmentLabel === null
                ? ['department_id' => 'The department (column K) is required.']
                : ($departmentId === null
                    ? ['department_id' => "No active department named \"{$departmentLabel}\" is offered at this site."]
                    : PpmPlanDepartment::problems($departmentId, null, (int) $data['site_id'], $actor));
            if ($departmentProblems !== []) {
                $errors[] = [
                    'row' => $row,
                    'message' => implode(' ', $departmentProblems),
                ];

                continue;
            }

            // A checklist or an asset this site doesn't have is the row's error, not a link left out silently.
            $linkProblems = $this->unknownLinks($assetSerialNumber, $checklistIds, (int) $data['site_id']);
            if ($linkProblems !== []) {
                $errors[] = [
                    'row' => $row,
                    'message' => implode(' ', $linkProblems),
                ];

                continue;
            }

            // P1-34 (INT-16): an asset named in column G needs a checklist in this row that covers it.
            if (is_string($assetSerialNumber) && trim($assetSerialNumber) !== '') {
                $serialAssetId = Asset::query()
                    ->where('serial_number', trim($assetSerialNumber))
                    ->when(isset($options['site_id']), fn ($query) => $query->where('site_id', $options['site_id']))
                    ->value('id');
                $rowChecklistIds = empty($checklistIds)
                    ? []
                    : PpmPlanSiteLinks::checklistsAtSite($checklistIds, (int) $data['site_id']);
                if ($serialAssetId && PpmPlanSiteLinks::uncoveredAssetIds([(int) $serialAssetId], $rowChecklistIds) !== []) {
                    $errors[] = [
                        'row' => $row,
                        'message' => "No checklist in this row covers the asset \"".trim($assetSerialNumber).'" (column G).',
                    ];

                    continue;
                }
            }

            try {
                $assetIdsToSync = [];

                $validChecklistIds = [];
                if (! empty($checklistIds)) {
                    // P1-33 (INT-02): only checklists for the upload site are linked.
                    $validChecklistIds = PpmPlanSiteLinks::checklistsAtSite($checklistIds, (int) $data['site_id']);

                    $checklists = Checklist::query()
                        ->whereIn('id', $validChecklistIds)
                        ->get(['category_id', 'asset_id']);

                    $assetIdsToSync = array_merge(
                        $assetIdsToSync,
                        AssetCategoryHierarchy::assetIdsForChecklists(
                            $checklists,
                            isset($options['site_id']) ? (int) $options['site_id'] : null
                        )
                    );
                }

                if (is_string($assetSerialNumber) && trim($assetSerialNumber) !== '') {
                    $assetQuery = Asset::query()->where('serial_number', trim($assetSerialNumber));
                    if (isset($options['site_id'])) {
                        $assetQuery->where('site_id', $options['site_id']);
                    }
                    $assetId = $assetQuery->value('id');
                    if ($assetId) {
                        $assetIdsToSync[] = (int) $assetId;
                    }
                }

                $assetIdsToSync = array_values(array_unique(array_filter($assetIdsToSync)));

                // Merge #9 / #12: columns L-O (a plan counted per machine) are for Industrial assets only.
                $validated = $validator->validated();
                $machineProblem = \App\Services\Industrial\RunningHoursSchedule::facilityAssetProblem(
                    ($validated['hours_interval'] ?? null) !== null || ($validated['calendar_every'] ?? null) !== null,
                    $assetIdsToSync,
                );
                if ($machineProblem !== null) {
                    $errors[] = ['row' => $row, 'message' => $machineProblem.' (columns L-O)'];

                    continue;
                }

                // Owner decision (Dec 22): a plan counted per machine needs a checklist (column H).
                $checklistProblem = \App\Services\Industrial\RunningHoursSchedule::checklistProblem(
                    ($validated['hours_interval'] ?? null) !== null || ($validated['calendar_every'] ?? null) !== null,
                    $validChecklistIds,
                );
                if ($checklistProblem !== null) {
                    $errors[] = ['row' => $row, 'message' => $checklistProblem.' (column H)'];

                    continue;
                }

                array_push($created, ...$this->importRowOnce($options, $row, PpmPlan::class, function () use ($validator, $options, $departmentId, $assetIdsToSync, $validChecklistIds, $assetId, $lastDone, $row) {
                    // P1-26: the person who ran the import is the plans' creator.
                    $plan = $this->ppmPlanService->create(array_merge($validator->validated(), [
                        'created_by' => isset($options['actor_id']) ? (int) $options['actor_id'] : null,
                        'department_id' => $departmentId,
                    ]));

                    if (! empty($assetIdsToSync)) {
                        $this->ppmPlanService->syncRelations($plan, 'assets', $assetIdsToSync);
                    }

                    if (! empty($validChecklistIds)) {
                        $this->ppmPlanService->syncRelations($plan, 'checklists', $validChecklistIds);
                    }

                    // V7 S6: where the row's asset stands on a plan counted per machine (decision Q2).
                    if ($assetId && ($lastDone['date'] !== null || $lastDone['hours'] !== null)) {
                        app(\App\Services\Industrial\RunningHoursSchedule::class)
                            ->setLastDone($plan->fresh(), (int) $assetId, $lastDone['date'], $lastDone['hours']);
                    }

                    return [
                        'id' => $plan->id,
                        'plan_number' => $plan->plan_number,
                        'row' => $row,
                    ];
                }));
            } catch (\Throwable $e) {
                $errors[] = [
                    'row' => $row,
                    'message' => $e->getMessage(),
                ];
            }

        }

        return ['created' => $created, 'errors' => [...$errors, ...$this->alreadyImportedNote()]];
    }

    /**
     * What this row names that the upload site doesn't have. The same message whether it is
     * another site's record or no record at all.
     *
     * @param  list<int>  $checklistIds
     * @return list<string>
     */
    private function unknownLinks(mixed $assetSerialNumber, array $checklistIds, int $siteId): array
    {
        $problems = [];

        $serial = is_string($assetSerialNumber) ? trim($assetSerialNumber) : '';
        if ($serial !== '' && ! Asset::query()->where('serial_number', $serial)->where('site_id', $siteId)->exists()) {
            $problems[] = "No asset with the serial number \"{$serial}\" (column G) at this site.";
        }

        $missing = array_diff($checklistIds, PpmPlanSiteLinks::checklistsAtSite($checklistIds, $siteId));
        if ($missing !== []) {
            $problems[] = 'Checklist '.implode(', ', $missing).' (column H) is not offered at this site.';
        }

        return $problems;
    }

    private function readRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row): array
    {
        $values = [];
        $colIndex = 0;
        foreach (range('A', 'O') as $col) {
            $coord = $col . $row;
            if (in_array($colIndex, self::DATE_COLUMNS, true)) {
                $values[] = $this->getCellFormattedValue($sheet, $coord);
            } else {
                $values[] = $this->getCellValue($sheet, $coord);
            }
            $colIndex++;
        }

        return $values;
    }

    private function getCellFormattedValue(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $coordinate): string
    {
        $cell = $sheet->getCell($coordinate);
        $value = $cell->getValue();
        if ($value === null || $value === '') {
            return '';
        }
        if ($value instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            return trim($value->getPlainText());
        }
        if (is_numeric($value)) {
            $floatVal = (float) $value;
            if ($floatVal >= 1 && $floatVal <= 1000000) {
                try {
                    $dt = ExcelDate::excelToDateTimeObject($floatVal);

                    return $dt->format('Y-m-d');
                } catch (\Throwable) {
                }
            }
        }

        return trim((string) $value);
    }

    private function mapRowToPlanData(array $row): array
    {
        $planNumber = $this->trim($row[0]);
        $nameEn = $this->trim($row[1]);
        $nameAr = $this->trim($row[2]);
        $frequency = $this->mapEnumValue($row[3], $this->frequencyLabelMap, FrequencyEnum::all());
        $status = $this->mapEnumValue($row[4], $this->statusLabelMap, PpmPlanStatusEnum::all());
        $startDate = $this->parseDate($row[5]);
        // P1-34 (INT-05): a start date that can't be read is the row's error, not an empty date.
        $rawStart = $this->trim($row[5] ?? null);
        $startDateUnreadable = $startDate === null && $rawStart !== '' ? $rawStart : null;
        $assetSerialNumber = $this->trim($row[6] ?? null);
        $checklistIds = $this->parseChecklistIds($row[7] ?? null);
        $serviceClass = $this->mapEnumValue($row[8] ?? null, $this->serviceClassLabelMap, ServiceClassEnum::all());
        $assignDueDays = $this->toInt($row[9] ?? null);
        $department = $this->trim($row[10] ?? null);
        // V7 S6: machine schedule (the observer keeps next_due empty on such a plan). Merge #9: columns L-O.
        $hoursInterval = $this->toInt($row[11] ?? null);
        $calendarEvery = $this->toInt($row[12] ?? null);
        $lastDoneDate = $this->parseDate((string) ($row[13] ?? ''));
        $lastDoneHours = is_numeric($row[14] ?? null) ? (float) $row[14] : null;

        $nextDue = $startDate;
        if ($startDate !== null && $frequency !== null) {
            // Template "Start Date" is the schedule anchor / first Open PPM day.
            // Past starts roll forward by frequency to the next occurrence (>= today).
            $nextDue = $this->ppmPlanService->calculateNextDueFromStartDate($startDate, $frequency);
        }

        // If the sheet says COMPLETED but the computed next_due is still coming
        // (today or in the future), we must set it back to ACTIVE so the system
        // will generate the next work orders on time.
        if ((int) ($status ?? 0) === PpmPlanStatusEnum::COMPLETED && $nextDue) {
            $today = Carbon::today()->startOfDay();
            $nextDueDate = Carbon::parse($nextDue)->startOfDay();
            if ($nextDueDate->greaterThanOrEqualTo($today)) {
                $status = PpmPlanStatusEnum::ACTIVE;
            }
        }

        $data = [
            'plan_number' => $planNumber ?: null,
            'name' => [
                'en' => $nameEn,
                'ar' => $nameAr,
            ],
            'frequency' => $frequency,
            'status' => $status,
            // Keep the sheet Start Date; next_due is the computed schedule date.
            'start_date' => $startDate,
            'next_due' => $nextDue,
            'assign_due_days' => $assignDueDays,
            'asset_serial_number' => $assetSerialNumber !== '' ? $assetSerialNumber : null,
            'checklist_ids' => $checklistIds,
            'service_class' => $serviceClass,
            'department' => $department !== '' ? $department : null,
            'start_date_unreadable' => $startDateUnreadable,
            'hours_interval' => $hoursInterval,
            'calendar_every' => $calendarEvery,
            'last_done_date' => $lastDoneDate,
            'last_done_hours' => $lastDoneHours,
        ];

        $filtered = array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== []);

        return $filtered;
    }

    /**
     * Parse checklist cell value into IDs.
     * Accepts:
     * - numeric IDs: "12" / "12,15"
     * - dropdown labels: "12 - HVAC Monthly Inspection | فحص ..."
     *
     * @return array<int>
     */
    private function parseChecklistIds(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        // Handle numeric cells directly (e.g. Excel may pass 12 or 12.0).
        if (is_numeric($raw)) {
            return [(int) $raw];
        }

        $value = $this->trim($raw);
        if ($value === '') {
            return [];
        }

        // Expected text formats:
        // - "12"
        // - "12,15"
        // - "12 - Checklist EN | Checklist AR"
        // - "12 - ... , 15 - ..."
        $parts = preg_split('/[,;]+/', $value) ?: [];
        $ids = [];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part === '') {
                continue;
            }

            if (ctype_digit($part)) {
                $ids[] = (int) $part;

                continue;
            }

            if (is_numeric($part)) {
                $ids[] = (int) $part;

                continue;
            }

            if (preg_match('/^\s*(\d+)\s*-\s*/', $part, $matches) === 1) {
                $ids[] = (int) $matches[1];

                continue;
            }

            // Last-resort extraction when the cell has unexpected text formatting.
            if (preg_match('/^\s*(\d+)/', $part, $matches) === 1) {
                $ids[] = (int) $matches[1];
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    private function trim(mixed $v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }

    private function parseDate(string $s): ?string
    {
        if ($s === '') {
            return null;
        }
        $ts = strtotime($s);
        if ($ts === false) {
            return null;
        }

        return date('Y-m-d', $ts);
    }

    /**
     * Build a lookup map from label (lowercased) to enum value.
     *
     * @param  array<int, string>  $labels
     * @return array<string, int>
     */
    private function buildLabelMap(array $labels): array
    {
        $map = [];
        foreach ($labels as $value => $label) {
            $key = strtolower(trim($label));
            if ($key !== '') {
                $map[$key] = (int) $value;
            }
        }

        return $map;
    }

    /**
     * Map either a numeric value or a label to its enum integer value.
     *
     * @param  mixed  $raw
     * @param  array<string, int>  $labelMap
     * @param  array<int, int>  $allowedValues
     */
    private function mapEnumValue(mixed $raw, array $labelMap, array $allowedValues): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw)) {
            $int = (int) $raw;

            return in_array($int, $allowedValues, true) ? $int : null;
        }

        $key = strtolower(trim((string) $raw));

        return $labelMap[$key] ?? null;
    }

    /**
     * P1-32: an active department that the site offers, by code or by English or Arabic name
     * (any case).
     */
    private function resolveDepartmentId(?string $label, int $siteId): ?int
    {
        if ($label === null || $label === '') {
            return null;
        }

        $needle = mb_strtolower(trim($label));
        $id = Department::query()
            ->where('active', true)
            ->whereHas('sites', fn ($sites) => $sites->whereKey($siteId))
            ->where(fn ($query) => $query
                ->whereRaw('LOWER(code) = ?', [$needle])
                ->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) = ?", [$needle])
                ->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.ar'))) = ?", [$needle]))
            ->orderBy('id')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    private function validationRules(): array
    {
        return [
            'plan_number' => ['nullable', 'string', 'max:255', 'unique:ppm_plans,plan_number'],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'frequency' => ['required', 'integer', Rule::in(FrequencyEnum::all())],
            'status' => ['required', 'integer', Rule::in(PpmPlanStatusEnum::all())],
            // P1-34 (INT-05): an Active plan needs a start date (column F).
            'start_date' => ['required_if:status,'.PpmPlanStatusEnum::ACTIVE, 'nullable', 'date'],
            'next_due' => ['nullable', 'date'],
            'last_completed' => ['nullable', 'date'],
            'assign_due_days' => ['nullable', 'integer', 'min:1', new FitsPpmCycle()],
            'site_id' => ['required', 'integer', ActiveExists::live('sites')],
            'service_class' => ['nullable', 'integer', Rule::in(ServiceClassEnum::all())],
            'hours_interval' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'calendar_every' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
