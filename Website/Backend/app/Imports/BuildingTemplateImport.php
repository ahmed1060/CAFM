<?php

namespace App\Imports;

use App\Imports\Concerns\ImportsRowRange;
use App\Imports\Concerns\ReadsImportSpreadsheet;
use App\Models\Building;
use App\Services\BuildingService;
use App\Support\ActiveExists;
use Illuminate\Support\Facades\Validator;

class BuildingTemplateImport
{
    use ImportsRowRange;
    use ReadsImportSpreadsheet;

    private const SHEET_NAME = 'Buildings';

    public function __construct(
        private BuildingService $buildingService
    ) {
    }

    /**
     * @param  array{site_id: int}  $options
     * @return array{created: array<int, array{id: int, row: int}>, errors: array<int, array{row: int, message: string}>}
     */
    public function import(string $filePath, array $options, ?int $chunkStartRow = null, ?int $chunkEndRow = null): array
    {
        $siteId = (int) $options['site_id'];

        $spreadsheet = $this->loadSpreadsheetRows(
            $filePath,
            self::SHEET_NAME,
            $chunkStartRow,
            $chunkEndRow
        );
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
            if ($this->rowAlreadyImported($options, $row, Building::class, $created)) {
                continue;
            }

            $data = $this->mapRowToBuildingData($rowData);
            $data['site_id'] = $siteId;

            $validator = Validator::make($data, $this->validationRules());
            if ($validator->fails()) {
                $errors[] = [
                    'row' => $row,
                    'message' => implode(' ', $validator->errors()->all()),
                ];

                continue;
            }

            try {
                array_push($created, ...$this->importRowOnce($options, $row, Building::class, function () use ($validator, $row) {
                    $building = $this->buildingService->create($validator->validated());

                    return [
                        'id' => $building->id,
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
        foreach (['A', 'B', 'C', 'D'] as $col) {
            $values[] = $this->getCellValue($sheet, $col . $row);
        }

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRowToBuildingData(array $row): array
    {
        $nameEn = $this->trimCell($row[0]);
        $nameAr = $this->trimCell($row[1]);
        $descEn = $this->trimCell($row[2] ?? '');
        $descAr = $this->trimCell($row[3] ?? '');

        $data = [
            'name' => $this->mapNameColumns($nameEn, $nameAr),
        ];

        $description = $this->mapDescriptionColumns($descEn, $descAr);
        if ($description !== null) {
            $data['description'] = $description;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function validationRules(): array
    {
        return [
            'site_id' => ['required', 'integer', ActiveExists::live('sites')],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string'],
            'description.ar' => ['nullable', 'string'],
        ];
    }
}
