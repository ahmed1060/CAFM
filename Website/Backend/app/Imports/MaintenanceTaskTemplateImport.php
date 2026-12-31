<?php

namespace App\Imports;

use App\Imports\Concerns\ImportsRowRange;
use App\Imports\Concerns\ReadsImportSpreadsheet;
use App\Models\MaintenanceTask;
use App\Services\ChecklistTaskGroupService;
use App\Services\MaintenanceTaskService;
use App\Support\ActiveExists;
use App\Support\PpmPlanSiteLinks;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MaintenanceTaskTemplateImport
{
    use ImportsRowRange;
    use ReadsImportSpreadsheet;

    /** Template columns: A=Checklist, B=Name EN, C=Name AR, D=Description, E=Required, F=Order, G=Group (EN | AR) */
    private const SHEET_NAME = 'Maintenance Tasks';

    public function __construct(
        private MaintenanceTaskService $maintenanceTaskService,
        private ChecklistTaskGroupService $checklistTaskGroupService
    ) {
    }

    /**
     * Import maintenance tasks from the uploaded template file.
     *
     * @param  string $filePath
     * @return array{created: array<int, array{id: int, row: int}>, errors: array<int, array{row: int, message: string}>}
     */
    public function import(string $filePath, array $options = [], ?int $chunkStartRow = null, ?int $chunkEndRow = null): array
    {
        $highestRow = $this->resolveWorksheetHighestRow($filePath, self::SHEET_NAME);
        $firstDataRow = 2;
        $loadStart = $chunkStartRow ?? $firstDataRow;
        $loadEnd = $chunkEndRow ?? $highestRow;

        // Load only this chunk (plus row 1) so large files do not exhaust PHP memory.
        $spreadsheet = $this->loadSpreadsheetRows($filePath, self::SHEET_NAME, $loadStart, max($loadStart, $loadEnd));
        $resolvedSheetName = $this->resolveWorksheetName($filePath, self::SHEET_NAME);
        $sheet = $spreadsheet->getSheetByName($resolvedSheetName) ?? $spreadsheet->getActiveSheet();

        $firstDataRow = $this->resolveFirstDataRow($sheet);
        [$fromRow, $toRow] = $this->rowLoopBounds($highestRow, $firstDataRow, $chunkStartRow, $chunkEndRow);

        $created = [];
        $errors = [];

        for ($row = $fromRow; $row <= $toRow; $row++) {
            $rowData = $this->readRow($sheet, $row);
            if ($this->isEmptyRow($rowData)) {
                continue;
            }
            if ($this->rowAlreadyImported($options, $row, MaintenanceTask::class, $created)) {
                continue;
            }

            $data = $this->mapRowToTaskData($rowData);

            $validator = Validator::make($data, $this->validationRules(isset($options['site_id']) ? null : ($options['allowed_site_ids'] ?? null)));
            if (isset($options['site_id'], $data['checklist_id'])
                && PpmPlanSiteLinks::checklistsAtSite([$data['checklist_id']], (int) $options['site_id']) === []) {
                $errors[] = ['row' => $row, 'message' => "Checklist {$data['checklist_id']} (column A) is not offered at this site."];

                continue;
            }
            if ($validator->fails()) {
                $errors[] = [
                    'row' => $row,
                    'message' => implode(' ', $validator->errors()->all()),
                ];

                continue;
            }

            try {
                $validated = $validator->validated();
                if (! isset($validated['order'])) {
                    $maxOrder = \App\Models\MaintenanceTask::where('checklist_id', $validated['checklist_id'])
                        ->max('order') ?? 0;
                    $validated['order'] = $maxOrder + 1;
                }

                $groupNames = $this->parseGroupLabel($rowData[6] ?? '');
                if ($groupNames !== null) {
                    $group = $this->checklistTaskGroupService->resolveByName(
                        $groupNames['en'],
                        $groupNames['ar'],
                        $options['allow_task_group_creation'] ?? false
                    );
                    $validated['task_group_id'] = $group->id;
                }

                array_push($created, ...$this->importRowOnce($options, $row, MaintenanceTask::class, function () use ($validated, $row) {
                    $task = $this->maintenanceTaskService->create($validated);

                    return [
                        'id' => $task->id,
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

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $sheet);

        return ['created' => $created, 'errors' => [...$errors, ...$this->alreadyImportedNote()]];
    }

    private function readRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row): array
    {
        $values = [];
        for ($col = 'A'; $col <= 'G'; $col++) {
            $values[] = $this->getCellValue($sheet, $col . $row);
        }

        return $values;
    }

    /**
     * Parse group dropdown label: "Name EN | Name AR"
     * Also accepts "ID - Name EN | Name AR" and a bare English name.
     *
     * @return array{en: string, ar: string}|null
     */
    private function parseGroupLabel(mixed $raw): ?array
    {
        $value = $this->trim($raw);
        if ($value === '') {
            return null;
        }

        // Strip leading "ID - " if present (same pattern as checklist labels).
        if (preg_match('/^\s*\d+\s*[-–—‑]\s*(.+)$/u', $value, $matches) === 1) {
            $value = trim($matches[1]);
        }

        if (str_contains($value, '|')) {
            [$en, $ar] = array_map('trim', explode('|', $value, 2));
            if ($en === '' && $ar === '') {
                return null;
            }

            return [
                'en' => $en !== '' ? $en : $ar,
                'ar' => $ar !== '' ? $ar : $en,
            ];
        }

        return [
            'en' => $value,
            'ar' => $value,
        ];
    }

    private function mapRowToTaskData(array $row): array
    {
        $checklistId = $this->parseChecklistId($row[0]);
        $nameEn = $this->trim($row[1]);
        $nameAr = $this->trim($row[2]);
        $description = $this->trim($row[3] ?? '');
        $required = $this->toBool($row[4] ?? null);
        $order = $this->toInt($row[5] ?? null);

        $data = [
            'checklist_id' => $checklistId,
            'name' => [
                'en' => $nameEn,
                'ar' => $nameAr,
            ],
            'description' => $description ?: null,
            'required' => $required,
            'order' => $order,
        ];

        return array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    private function trim(mixed $v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }

    private function toBool(mixed $v): ?bool
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_bool($v)) {
            return $v;
        }
        $n = (int) $v;
        if ($n === 1) {
            return true;
        }
        if ($n === 0) {
            return false;
        }

        return null;
    }

    /**
     * Row 1 is a header unless column A already looks like a checklist id/label
     * (e.g. pasted data starting at A1 with no template headers).
     */
    private function resolveFirstDataRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): int
    {
        $a1 = $this->getCellValue($sheet, 'A1');
        if ($this->parseChecklistId($a1) !== null) {
            return 1;
        }

        return 2;
    }

    /**
     * Parse checklist value from either numeric ID or dropdown label
     * e.g. "7714 - External drainage | صرف خارجي | Asset: ...".
     */
    private function parseChecklistId(mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        // Excel may pass 7714 or 7714.0 for a numeric cell.
        if (is_numeric($raw)) {
            return (int) $raw;
        }

        $value = $this->trim($raw);
        if ($value === '') {
            return null;
        }

        // "7714 - Name | ..." including en/em/non-breaking dashes.
        if (preg_match('/^\s*(\d+)\s*[-–—‑]\s*/u', $value, $matches) === 1) {
            return (int) $matches[1];
        }

        // Last resort: leading digits (e.g. "7714 External drainage...").
        if (preg_match('/^\s*(\d+)/u', $value, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    private function validationRules(?array $allowedSiteIds): array
    {
        $parentRule = Rule::exists('ppm_checklists', 'id')->whereNull('deleted_at');
        if ($allowedSiteIds !== null) {
            $parentRule->whereIn('site_id', $allowedSiteIds);
        }

        return [
            'checklist_id' => ['required', 'integer', $parentRule],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'required' => ['nullable', 'boolean'],
            'order' => ['nullable', 'integer', 'min:0'],
            'task_group_id' => ['nullable', 'integer', ActiveExists::live('checklist_task_groups')],
        ];
    }
}
