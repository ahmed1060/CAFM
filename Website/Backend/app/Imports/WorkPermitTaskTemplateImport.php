<?php

namespace App\Imports;

use App\Enums\WorkPermitWorkTypeEnum;
use App\Imports\Concerns\ImportsRowRange;
use App\Models\WorkPermitTask;
use App\Services\WorkPermitTaskService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;

class WorkPermitTaskTemplateImport
{
    use ImportsRowRange;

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
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getSheetByName(self::SHEET_NAME) ?? $spreadsheet->getActiveSheet();

        $created = [];
        $errors = [];
        $rowNumber = 2;
        $highestRow = $sheet->getHighestDataRow();
        [$fromRow, $toRow] = $this->rowLoopBounds($highestRow, 2, $chunkStartRow, $chunkEndRow);

        for ($row = $fromRow; $row <= $toRow; $row++) {
            $rowData = $this->readRow($sheet, $row);
            if ($this->isEmptyRow($rowData)) {
                continue;
            }

            $mapped = $this->mapRowToData($rowData);

            $validator = Validator::make($mapped, $this->validationRules($options['allowed_site_ids'] ?? null));
            if ($validator->fails()) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => implode(' ', $validator->errors()->all()),
                ];
                $rowNumber++;

                continue;
            }

            $data = $validator->validated();
            if (! isset($data['order'])) {
                $maxOrder = WorkPermitTask::where('work_permit_id', $data['work_permit_id'])->max('order') ?? 0;
                $data['order'] = $maxOrder + 1;
            }

            try {
                $task = $this->workPermitTaskService->create($data);
                $name = $task->name;
                $created[] = [
                    'id' => $task->id,
                    'name' => is_array($name) ? $name : ['en' => (string) $name, 'ar' => ''],
                    'row' => $rowNumber,
                ];
            } catch (\Throwable $e) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => $e->getMessage(),
                ];
            }

            $rowNumber++;
        }

        return ['created' => $created, 'errors' => $errors];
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

    private function getCellValue(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $coordinate): mixed
    {
        $cell = $sheet->getCell($coordinate);
        $value = $cell->getValue();
        if ($value instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            return $value->getPlainText();
        }

        return $value;
    }

    private function isEmptyRow(array $rowData): bool
    {
        $trimmed = array_map(function ($v) {
            return is_scalar($v) ? trim((string) $v) : $v;
        }, $rowData);

        return implode('', $trimmed) === '';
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

    private function toInt(mixed $v): ?int
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return (int) $v;
        }

        return null;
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
