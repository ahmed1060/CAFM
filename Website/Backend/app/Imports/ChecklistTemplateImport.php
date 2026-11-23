<?php

namespace App\Imports;

use App\Imports\Concerns\ImportsRowRange;
use App\Enums\FrequencyEnum;
use App\Models\Asset;
use App\Services\ChecklistService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ChecklistTemplateImport
{
    use ImportsRowRange;

    /** Template columns: A=Name EN, B=Name AR, C=Category ID, D=Frequency, E=Duration, F=Safety Notes, G=Asset Name (ID - EN | AR) */
    private const SHEET_NAME = 'Checklists';

    /**
     * @var array<string, int>
     */
    private array $frequencyLabelMap;

    public function __construct(
        private ChecklistService $checklistService
    ) {
        $this->frequencyLabelMap = $this->buildLabelMap(FrequencyEnum::labels());
    }

    /**
     * Import checklists from the uploaded template file.
     *
     * @param  string $filePath
     * @return array{created: array<int, array{id: int, row: int}>, errors: array<int, array{row: int, message: string}>}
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

            $data = $this->mapRowToChecklistData($rowData);
            $assetLabel = $data['asset_label'] ?? null;
            unset($data['asset_label']);

            $assetId = $this->parseAssetId($assetLabel);
            if (is_string($assetLabel) && trim($assetLabel) !== '' && $assetId === null) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => 'Asset not found: ' . trim($assetLabel) . '.',
                ];
                $rowNumber++;

                continue;
            }

            if ($assetId !== null) {
                $data['asset_id'] = $assetId;
            }

            $fallbackSiteId = isset($options['site_id']) ? (int) $options['site_id'] : null;
            $this->checklistService->applySiteId($data, $fallbackSiteId);

            $assignmentError = $this->validateAssignment($data);
            if ($assignmentError !== null) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => $assignmentError,
                ];
                $rowNumber++;

                continue;
            }

            $validator = Validator::make($data, $this->validationRules());
            if ($validator->fails()) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => implode(' ', $validator->errors()->all()),
                ];
                $rowNumber++;

                continue;
            }

            try {
                $checklist = $this->checklistService->create($validator->validated());
                $created[] = [
                    'id' => $checklist->id,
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
        for ($col = 'A'; $col <= 'G'; $col++) {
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

    private function mapRowToChecklistData(array $row): array
    {
        $nameEn = $this->trim($row[0]);
        $nameAr = $this->trim($row[1]);
        $categoryId = $this->parseCategoryId($row[2] ?? null);
        $frequency = $this->mapEnumValue($row[3], $this->frequencyLabelMap, FrequencyEnum::all());
        $duration = $this->trim($row[4] ?? '');
        $safetyNotes = $this->trim($row[5] ?? '');
        $assetLabel = $this->trim($row[6] ?? '');

        $data = [
            'name' => [
                'en' => $nameEn,
                'ar' => $nameAr,
            ],
            'category_id' => $categoryId,
            'frequency' => $frequency,
            'duration' => $duration ?: null,
            'safety_notes' => $safetyNotes ?: null,
            'asset_label' => $assetLabel !== '' ? $assetLabel : null,
        ];

        return array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    /**
     * Parse asset value from numeric ID, dropdown label "ID - EN | AR", or "EN | AR".
     */
    private function parseAssetId(mixed $raw): ?int
    {
        $int = $this->toInt($raw);
        if ($int !== null) {
            $assetId = Asset::query()->where('id', $int)->value('id');

            return $assetId !== null ? (int) $assetId : null;
        }

        $value = $this->trim($raw);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\s*(\d+)\s*-\s*/', $value, $matches) === 1) {
            $assetId = Asset::query()->where('id', (int) $matches[1])->value('id');
            if ($assetId !== null) {
                return (int) $assetId;
            }
        }

        if (str_contains($value, '|')) {
            [$nameEn, $nameAr] = array_map('trim', explode('|', $value, 2));
            $query = Asset::query();
            if ($nameEn !== '') {
                $query->where('name->en', $nameEn);
            }
            if ($nameAr !== '') {
                $query->where('name->ar', $nameAr);
            }
            $assetId = $query->value('id');
            if ($assetId !== null) {
                return (int) $assetId;
            }
        }

        $assetId = Asset::query()
            ->where(function ($query) use ($value) {
                $query->where('name->en', $value)->orWhere('name->ar', $value);
            })
            ->value('id');

        return $assetId !== null ? (int) $assetId : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateAssignment(array $data): ?string
    {
        $hasCategory = isset($data['category_id']) && $data['category_id'] !== null;
        $hasAsset = isset($data['asset_id']) && $data['asset_id'] !== null;

        if ($hasCategory && $hasAsset) {
            return 'Use either Category or Asset Name, not both.';
        }

        return null;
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

    /**
     * Parse category value from either numeric ID or dropdown label "ID - EN | AR".
     */
    private function parseCategoryId(mixed $raw): ?int
    {
        $int = $this->toInt($raw);
        if ($int !== null) {
            return $int;
        }

        $value = $this->trim($raw);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\s*(\d+)\s*-\s*/', $value, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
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

    private function validationRules(): array
    {
        return [
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:asset_categories,id'],
            'asset_id' => ['nullable', 'integer', 'exists:assets,id'],
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'frequency' => ['required', 'integer', Rule::in(FrequencyEnum::all())],
            'duration' => ['nullable', 'string', 'max:255'],
            'safety_notes' => ['nullable', 'string'],
        ];
    }
}
