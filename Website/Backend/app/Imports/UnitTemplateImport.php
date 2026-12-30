<?php

namespace App\Imports;

use App\Enums\UnitStatusEnum;
use App\Imports\Concerns\ImportsRowRange;
use App\Imports\Concerns\ReadsImportSpreadsheet;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Unit;
use App\Services\UnitService;
use App\Support\ActiveExists;
use App\Support\LocationHierarchy;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UnitTemplateImport
{
    use ImportsRowRange;
    use ReadsImportSpreadsheet;

    private const SHEET_NAME = 'Units';

    /** @var array<string, int> */
    private array $statusLabelMap;

    /** @var array<string, int|null> */
    private array $buildingIdCache = [];

    /** @var array<string, int|null> */
    private array $floorIdCache = [];

    /** @var array<int, int> */
    private array $buildingSiteIdCache = [];

    public function __construct(
        private UnitService $unitService
    ) {
        $this->statusLabelMap = $this->buildStatusLabelMap();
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
            if ($this->rowAlreadyImported($options, $row, Unit::class, $created)) {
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

            $floorRaw = $this->trimCell($rowData[1] ?? '');
            $floorId = null;
            if ($floorRaw !== '') {
                $floorId = $this->resolveFloorId($rowData[1], $buildingId);
                if ($floorId === null) {
                    $errors[] = [
                        'row' => $row,
                        'message' => 'No floor found matching name: ' . $floorRaw,
                    ];

                    continue;
                }
            }

            $data = $this->mapRowToUnitData($rowData, $buildingId, $floorId, $siteId);

            $validator = Validator::make($data, $this->validationRules());
            $validator->after(function ($v) use ($data) {
                LocationHierarchy::validateUnitPlacement($v, $data);
            });

            if ($validator->fails()) {
                $errors[] = [
                    'row' => $row,
                    'message' => implode(' ', $validator->errors()->all()),
                ];

                continue;
            }

            try {
                array_push($created, ...$this->importRowOnce($options, $row, Unit::class, function () use ($validator, $row) {
                    $unit = $this->unitService->create($validator->validated());

                    return [
                        'id' => $unit->id,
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
        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'] as $col) {
            $values[] = $this->getCellValue($sheet, $col . $row);
        }

        return $values;
    }

    /**
     * Resolve building by name (ignores any ID in the label). Pure numeric falls back to ID.
     */
    private function resolveBuildingId(mixed $raw, ?int $siteId): ?int
    {
        $cacheKey = ($siteId ?? 0) . '|' . $this->trimCell($raw);
        if (array_key_exists($cacheKey, $this->buildingIdCache)) {
            return $this->buildingIdCache[$cacheKey];
        }

        $names = $this->parseNamesFromCell($raw);
        if ($names !== null) {
            $query = Building::query();
            if ($siteId !== null) {
                $query->where('site_id', $siteId);
            }

            $buildingId = $this->resolveIdByTranslatableName($query, $names);
            $this->buildingIdCache[$cacheKey] = $buildingId;

            return $buildingId;
        }

        $buildingId = $this->parseIdFromCell($raw);
        if ($buildingId === null) {
            $this->buildingIdCache[$cacheKey] = null;

            return null;
        }

        $query = Building::query()->where('id', $buildingId);
        if ($siteId !== null) {
            $query->where('site_id', $siteId);
        }

        $id = $query->value('id');

        $resolvedId = $id !== null ? (int) $id : null;
        $this->buildingIdCache[$cacheKey] = $resolvedId;

        return $resolvedId;
    }

    /**
     * Resolve floor by name within the building (ignores any ID in the label).
     */
    private function resolveFloorId(mixed $raw, int $buildingId): ?int
    {
        $cacheKey = $buildingId . '|' . $this->trimCell($raw);
        if (array_key_exists($cacheKey, $this->floorIdCache)) {
            return $this->floorIdCache[$cacheKey];
        }

        $names = $this->parseNamesFromCell($raw);
        if ($names !== null) {
            $floorId = $this->resolveIdByTranslatableName(
                Floor::query()->where('building_id', $buildingId),
                $names
            );
            $this->floorIdCache[$cacheKey] = $floorId;

            return $floorId;
        }

        $floorId = $this->parseIdFromCell($raw);
        if ($floorId === null) {
            $this->floorIdCache[$cacheKey] = null;

            return null;
        }

        $id = Floor::query()
            ->where('id', $floorId)
            ->where('building_id', $buildingId)
            ->value('id');

        $resolvedId = $id !== null ? (int) $id : null;
        $this->floorIdCache[$cacheKey] = $resolvedId;

        return $resolvedId;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRowToUnitData(array $row, int $buildingId, ?int $floorId, ?int $defaultSiteId): array
    {
        $nameEn = $this->trimCell($row[2]);
        $nameAr = $this->trimCell($row[3]);
        $descEn = $this->trimCell($row[4] ?? '');
        $descAr = $this->trimCell($row[5] ?? '');
        $unitCode = $this->trimCell($row[6] ?? '');
        $status = $this->parseStatus($row[7] ?? null);

        $siteId = $this->buildingSiteIdCache[$buildingId]
            ??= (int) (Building::query()->whereKey($buildingId)->value('site_id') ?? $defaultSiteId);

        $data = [
            'site_id' => $siteId,
            'building_id' => $buildingId,
            'floor_id' => $floorId,
            'name' => $this->mapNameColumns($nameEn, $nameAr),
            'status' => $status ?? UnitStatusEnum::ACTIVE,
        ];

        $description = $this->mapDescriptionColumns($descEn, $descAr);
        if ($description !== null) {
            $data['description'] = $description;
        }

        if ($unitCode !== '') {
            $data['unit_code'] = $unitCode;
        }

        return $data;
    }

    private function parseStatus(mixed $raw): ?int
    {
        $int = $this->toInt($raw);
        if ($int !== null && in_array($int, UnitStatusEnum::all(), true)) {
            return $int;
        }

        $label = strtolower($this->trimCell($raw));
        if ($label === '') {
            return null;
        }

        return $this->statusLabelMap[$label] ?? null;
    }

    /**
     * @return array<string, int>
     */
    private function buildStatusLabelMap(): array
    {
        $map = [];
        foreach (['active' => UnitStatusEnum::ACTIVE, 'inactive' => UnitStatusEnum::INACTIVE] as $label => $value) {
            $map[$label] = $value;
        }

        return $map;
    }

    /**
     * @return array<string, mixed>
     */
    private function validationRules(): array
    {
        return [
            'site_id' => ['required', 'integer', ActiveExists::live('sites')],
            'building_id' => ['required', 'integer', ActiveExists::live('buildings')],
            'floor_id' => ['nullable', 'integer', ActiveExists::live('floors')],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string'],
            'description.ar' => ['nullable', 'string'],
            'unit_code' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'integer', Rule::in(UnitStatusEnum::all())],
        ];
    }
}
