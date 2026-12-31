<?php

namespace App\Imports;

use App\Enums\WorkPermitWorkTypeEnum;
use App\Imports\Concerns\ImportsRowRange;
use App\Imports\Concerns\ReadsImportSpreadsheet;
use App\Models\WorkPermitTask;
use App\Services\WorkPermitTaskService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class WorkPermitTaskTemplateImport
{
    use ImportsRowRange;
    use ReadsImportSpreadsheet;

    private const SHEET_NAME = 'Work Permit Tasks';

    public function __construct(
        private WorkPermitTaskService $workPermitTaskService
    ) {
    }

    /**
     * Import work permit tasks from the uploaded template file.
     *
     * @return array{created: array<int, array{id: int, name: array, row: int}>, errors: array<int, array{row: int, message: string}>}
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
            if ($this->rowAlreadyImported($options, $row, WorkPermitTask::class, $created)) {
                continue;
            }

            $mapped = $this->mapRowToData($rowData);

            $validator = Validator::make($mapped, $this->validationRules(isset($options['site_id']) ? [(int) $options['site_id']] : ($options['allowed_site_ids'] ?? null)));
            if ($validator->fails()) {
                $errors[] = [
                    'row' => $row,
                    'message' => implode(' ', $validator->errors()->all()),
                ];

                continue;
            }

            $data = $validator->validated();
            if (! isset($data['order'])) {
                $maxOrder = WorkPermitTask::where('work_permit_id', $data['work_permit_id'])->max('order') ?? 0;
                $data['order'] = $maxOrder + 1;
            }

            try {
                array_push($created, ...$this->importRowOnce($options, $row, WorkPermitTask::class, function () use ($data, $row) {
                    $task = $this->workPermitTaskService->create($data);
                    $name = $task->name;

                    return [
                        'id' => $task->id,
                        'name' => is_array($name) ? $name : ['en' => (string) $name, 'ar' => ''],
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

    private function readRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row): array
    {
        $values = [];
        for ($colIndex = 0; $colIndex <= 6; $colIndex++) {
            $col = chr(ord('A') + $colIndex);
            $values[] = $this->getCellValue($sheet, $col . $row);
        }

        return $values;
    }

    private function mapRowToData(array $row): array
    {
        $workPermitId = $this->toInt($row[0]);
        $workType = $this->toInt($row[1]);
        $nameEn = $this->trim($row[2]);
        $nameAr = $this->trim($row[3]);
        $description = $this->trim($row[4]);
        $required = $this->toRequired($row[5]);
        $order = $this->toInt($row[6]);

        return [
            'work_permit_id' => $workPermitId,
            'work_type' => $workType,
            'name' => [
                'en' => $nameEn,
                'ar' => $nameAr,
            ],
            'description' => $description ?: null,
            'required' => $required,
            'order' => $order,
        ];
    }

    private function toRequired(mixed $v): bool
    {
        if ($v === null || $v === '') {
            return false;
        }
        if (is_bool($v)) {
            return $v;
        }
        if (is_numeric($v)) {
            return (int) $v === 1;
        }

        return strtolower((string) $v) === '1' || strtolower((string) $v) === 'yes' || strtolower((string) $v) === 'true';
    }

    private function trim(mixed $v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }

    private function validationRules(?array $allowedSiteIds): array
    {
        $parentRule = Rule::exists('work_permits', 'id')->whereNull('deleted_at');
        if ($allowedSiteIds !== null) {
            $parentRule->whereIn('site_id', $allowedSiteIds);
        }

        return [
            'work_permit_id' => ['required', 'integer', $parentRule],
            'work_type' => ['nullable', 'integer', Rule::in(WorkPermitWorkTypeEnum::all())],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'required' => ['sometimes', 'boolean'],
            'order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
