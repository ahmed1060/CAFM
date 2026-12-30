<?php

namespace App\Imports;

use App\Enums\SafetyCategoryEnum;
use App\Enums\WorkPermitWorkTypeEnum;
use App\Imports\Concerns\ImportsRowRange;
use App\Imports\Concerns\ReadsImportSpreadsheet;
use App\Models\AssetCategory;
use App\Models\WorkPermit;
use App\Services\WorkPermitService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class WorkPermitTemplateImport
{
    use ImportsRowRange;
    use ReadsImportSpreadsheet;

    private const SHEET_NAME = 'Work Permits';

    /** Column index for Last Updated (Excel serial date) */
    private const DATE_COLUMN_INDEX = 5;

    public function __construct(
        private WorkPermitService $workPermitService
    ) {
    }

    /**
     * Import work permits from the uploaded template file.
     *
     * @param  string $filePath
     * @return array{created: array<int, array{id: int, name: string, row: int}>, errors: array<int, array{row: int, message: string}>}
     */
    public function import(string $filePath, array $options = [], ?int $chunkStartRow = null, ?int $chunkEndRow = null): array
    {
        $spreadsheet = $this->loadSpreadsheetRows($filePath, self::SHEET_NAME, $chunkStartRow, $chunkEndRow);
        $sheet = $spreadsheet->getSheetByName(self::SHEET_NAME) ?? $spreadsheet->getActiveSheet();

        $created = [];
        $errors = [];
        $columns = $this->columnMap($sheet);
        $maxIndex = max($columns);
        $highestRow = $sheet->getHighestDataRow();
        [$fromRow, $toRow] = $this->rowLoopBounds($highestRow, 2, $chunkStartRow, $chunkEndRow);

        for ($row = $fromRow; $row <= $toRow; $row++) {
            $rowData = $this->readRow($sheet, $row, $maxIndex, $columns['last_updated']);
            if ($this->isEmptyRow($rowData)) {
                continue;
            }
            if ($this->rowAlreadyImported($options, $row, WorkPermit::class, $created)) {
                continue;
            }

            $mapped = $this->mapRowToData($rowData, $columns);
            $categoryId = $mapped['asset_category_id'] ?? null;
            unset($mapped['asset_category_id']);

            $validator = Validator::make($mapped, $this->validationRules());
            if ($validator->fails()) {
                $errors[] = [
                    'row' => $row,
                    'message' => implode(' ', $validator->errors()->all()),
                ];

                continue;
            }

            try {
                $payload = $validator->validated();
                if (! empty($options['site_id'])) {
                    $payload['site_id'] = (int) $options['site_id'];
                }

                if ($categoryId !== null && $categoryId !== '') {
                    $categoryId = is_numeric($categoryId) ? (int) $categoryId : null;
                    if ($categoryId && AssetCategory::where('id', $categoryId)->exists()) {
                        $payload['asset_category_id'] = $categoryId;
                    }
                }

                array_push($created, ...$this->importRowOnce($options, $row, WorkPermit::class, function () use ($payload, $row) {
                    $workPermit = $this->workPermitService->create($payload);

                    return [
                        'id' => $workPermit->id,
                        'name' => $workPermit->name,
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
     * @return array{checklist_number: int, name: int, description: int, category: int, mandatory: int, last_updated: int, asset_category_id: int, work_type: int|null}
     */
    private function columnMap(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        $map = [
            'checklist_number' => 0,
            'name' => 1,
            'description' => 2,
            'category' => 3,
            'mandatory' => 4,
            'last_updated' => self::DATE_COLUMN_INDEX,
            'asset_category_id' => 6,
            // CLS-07: a file made before the permit type has no such column.
            'work_type' => null,
        ];

        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn(1));
        for ($index = 1; $index <= $highestColumn; $index++) {
            $header = $this->normalizeLabel((string) $this->getCellValue($sheet, Coordinate::stringFromColumnIndex($index) . '1'));
            if ($header === '') {
                continue;
            }

            $column = $index - 1;
            if (str_contains($header, 'safety category')) {
                $map['category'] = $column;
            } elseif (str_contains($header, 'permit type')) {
                $map['work_type'] = $column;
            } elseif (str_contains($header, 'asset category')) {
                $map['asset_category_id'] = $column;
            } elseif (str_contains($header, 'checklist')) {
                $map['checklist_number'] = $column;
            } elseif (str_contains($header, 'description')) {
                $map['description'] = $column;
            } elseif (str_contains($header, 'mandatory')) {
                $map['mandatory'] = $column;
            } elseif (str_contains($header, 'last updated')) {
                $map['last_updated'] = $column;
            } elseif (str_starts_with($header, 'name')) {
                $map['name'] = $column;
            }
        }

        return $map;
    }

    /**
     * @param  array{checklist_number: int, name: int, description: int, category: int, mandatory: int, last_updated: int, asset_category_id: int, work_type: int|null}  $columns
     * @return array<int, mixed>
     */
    private function readRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row, int $maxIndex, int $dateColumn): array
    {
        $values = [];
        for ($colIndex = 0; $colIndex <= $maxIndex; $colIndex++) {
            $coord = Coordinate::stringFromColumnIndex($colIndex + 1) . $row;
            if ($colIndex === $dateColumn) {
                $values[] = $this->getCellFormattedValue($sheet, $coord);
            } else {
                $values[] = $this->getCellValue($sheet, $coord);
            }
        }

        return $values;
    }

    private function getCellValue(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $coordinate): mixed
    {
        $cell = $sheet->getCell($coordinate);
        $value = $cell->getValue();
        if ($value instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            $value = $value->getPlainText();
        }

        if ($this->isBlank($value)) {
            try {
                $calculated = $cell->getCalculatedValue();
                if ($calculated instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
                    $calculated = $calculated->getPlainText();
                }
                if (! $this->isBlank($calculated)) {
                    $value = $calculated;
                }
            } catch (\Throwable) {
            }
        }

        if ($this->isBlank($value)) {
            $formatted = $cell->getFormattedValue();
            if (! $this->isBlank($formatted)) {
                $value = $formatted;
            }
        }

        return $value;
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

    /**
     * @param  array<int, mixed>  $row
     * @param  array{checklist_number: int, name: int, description: int, category: int, mandatory: int, last_updated: int, asset_category_id: int, work_type: int|null}  $columns
     */
    private function mapRowToData(array $row, array $columns): array
    {
        $checklistNumber = $this->trim($row[$columns['checklist_number']] ?? null);
        $name = $this->trim($row[$columns['name']] ?? null);
        $description = $this->trim($row[$columns['description']] ?? null);
        $category = $this->mapLabel($row[$columns['category']] ?? null, SafetyCategoryEnum::labels());
        $rawWorkType = $columns['work_type'] === null ? null : ($row[$columns['work_type']] ?? null);
        // 0 is no type: a text that is not in the list is reported, not dropped.
        $workType = $this->isBlank($rawWorkType) ? null : ($this->mapLabel($rawWorkType, WorkPermitWorkTypeEnum::labels()) ?? 0);
        $mandatory = $this->toMandatory($row[$columns['mandatory']] ?? null);
        $lastUpdated = $this->parseDate($this->trim($row[$columns['last_updated']] ?? null));
        $assetCategoryId = $this->parseAssetCategoryId($row[$columns['asset_category_id']] ?? null);

        $data = [
            'checklist_number' => $checklistNumber ?: null,
            'name' => $name,
            'description' => $description ?: null,
            'category' => $category,
            'work_type' => $workType,
            'mandatory' => $mandatory,
            'last_updated' => $lastUpdated,
            'asset_category_id' => $assetCategoryId,
        ];

        $filtered = array_filter(
            $data,
            fn ($v, $k) => in_array($k, ['asset_category_id', 'mandatory'], true) || ($v !== null && $v !== ''),
            ARRAY_FILTER_USE_BOTH
        );

        return $filtered;
    }

    private function toMandatory(mixed $v): bool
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

        $value = strtolower(trim((string) $v));

        return in_array($value, ['1', 'yes', 'true'], true);
    }

    /**
     * The id behind a dropdown label, or behind the id itself.
     *
     * @param  array<int, string>  $labels
     */
    private function mapLabel(mixed $raw, array $labels): ?int
    {
        if (is_object($raw) && method_exists($raw, '__toString')) {
            $raw = (string) $raw;
        }

        if ($this->isBlank($raw)) {
            return null;
        }

        if (is_numeric($raw)) {
            $int = (int) $raw;

            return isset($labels[$int]) ? $int : null;
        }

        $key = $this->normalizeLabel((string) $raw);
        if ($key === '') {
            return null;
        }

        if (preg_match('/^(\d+)\b/u', $key, $matches) === 1) {
            $int = (int) $matches[1];
            if (isset($labels[$int])) {
                return $int;
            }
        }

        foreach ($labels as $value => $label) {
            if ($key === $this->normalizeLabel($label)) {
                return (int) $value;
            }
        }

        return null;
    }

    private function normalizeLabel(string $value): string
    {
        $value = str_replace(["\u{00A0}", "\u{200B}", "\u{200C}", "\u{200D}", "\u{FEFF}"], ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return strtolower(trim($value, " \t\n\r\0\x0B'\""));
    }

    private function isBlank(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        return false;
    }

    private function trim(mixed $v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }

    /**
     * Accept a numeric ID or a dropdown label "ID - EN | AR".
     */
    private function parseAssetCategoryId(mixed $v): ?int
    {
        $int = $this->toInt($v);
        if ($int !== null) {
            return $int;
        }

        $value = $this->trim($v);
        if ($value !== '' && preg_match('/^\s*(\d+)\s*-\s*/', $value, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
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

    private function validationRules(): array
    {
        return [
            'checklist_number' => ['nullable', 'string', 'max:255', 'unique:work_permits,checklist_number'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['required', 'integer', Rule::in(SafetyCategoryEnum::all())],
            'work_type' => ['nullable', 'integer', Rule::in(WorkPermitWorkTypeEnum::all())],
            'mandatory' => ['sometimes', 'boolean'],
            'last_updated' => ['nullable', 'date'],
        ];
    }
}
