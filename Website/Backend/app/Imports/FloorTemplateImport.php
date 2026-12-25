<?php

namespace App\Imports;

use App\Imports\Concerns\ImportsRowRange;
use App\Imports\Concerns\ReadsImportSpreadsheet;
use App\Models\Building;
use App\Models\Floor;
use App\Services\FloorService;
use App\Support\ActiveExists;
use Illuminate\Support\Facades\Validator;

class FloorTemplateImport
{
    use ImportsRowRange;
    use ReadsImportSpreadsheet;

    private const SHEET_NAME = 'Floors';

    public function __construct(
        private FloorService $floorService
    ) {
    }

    /**
     * @param  array{site_id?: int|null}  $options
     * @return array{created: array<int, array{id: int, row: int}>, errors: array<int, array{row: int, message: string}>}
     */
    public function import(string $filePath, array $options = [], ?int $chunkStartRow = null, ?int $chunkEndRow = null): array
    {
        $siteId = isset($options['site_id']) ? (int) $options['site_id'] : null;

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
            if ($this->rowAlreadyImported($options, $row, Floor::class, $created)) {
                continue;
            }

            $buildingId = $this->resolveBuildingId($rowData[0] ?? null, $siteId);
            if ($buildingId === null) {
                $label = $this->trimCell($rowData[0] ?? '');
                $errors[] = [
                    'row' => $row,
                    'message' => $label === ''
                        ? 'Building is required.'
                        : 'No building found matching name: ' . $label,
                ];

                continue;
            }

            $data = $this->mapRowToFloorData($rowData, $buildingId);

            $validator = Validator::make($data, $this->validationRules());
            if ($validator->fails()) {
                $errors[] = [
                    'row' => $row,
                    'message' => implode(' ', $validator->errors()->all()),
                ];

                continue;
            }

            try {
                array_push($created, ...$this->importRowOnce($options, $row, Floor::class, function () use ($validator, $row) {
                    $floor = $this->floorService->create($validator->validated());

                    return [
                        'id' => $floor->id,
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
        foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
            $values[] = $this->getCellValue($sheet, $col . $row);
        }

        return $values;
    }

    /**
     * Resolve building by name from the cell (ignores any ID in "ID - EN | AR").
     * Pure numeric cells still resolve by building ID for backward compatibility.
     */
    private function resolveBuildingId(mixed $raw, ?int $siteId): ?int
    {
        $names = $this->parseNamesFromCell($raw);
        if ($names !== null) {
            $query = Building::query();
            if ($siteId !== null) {
                $query->where('site_id', $siteId);
            }

            return $this->resolveIdByTranslatableName($query, $names);
        }

        $buildingId = $this->parseIdFromCell($raw);
        if ($buildingId === null) {
            return null;
        }

        $query = Building::query()->where('id', $buildingId);
        if ($siteId !== null) {
            $query->where('site_id', $siteId);
        }

        $id = $query->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRowToFloorData(array $row, int $buildingId): array
    {
        $nameEn = $this->trimCell($row[1]);
        $nameAr = $this->trimCell($row[2]);
        $descEn = $this->trimCell($row[3] ?? '');
        $descAr = $this->trimCell($row[4] ?? '');

        $data = [
            'building_id' => $buildingId,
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
            'building_id' => ['required', 'integer', ActiveExists::live('buildings')],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string'],
            'description.ar' => ['nullable', 'string'],
        ];
    }
}
