<?php

namespace App\Imports;

use App\Enums\AssetDomainEnum;
use App\Imports\Concerns\ImportsRowRange;
use App\Imports\Concerns\ReadsImportSpreadsheet;
use App\Models\Asset;
use App\Services\Industrial\SparePartCatalogService;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Spare parts file (V7, Industrial only): one row per part fitted at a place on a machine.
 *
 * Columns are found by their header name, in any order, so the client's own file loads as it is.
 * The Asset ID is the machine's serial number at the chosen site. An empty cell never wipes a
 * value already stored; stock and min stock go to the chosen site.
 */
class SparePartTemplateImport
{
    use ImportsRowRange;
    use ReadsImportSpreadsheet;

    public const SHEET_NAME = 'Spare Parts';

    /** Header names (lower case, letters and digits only) => field. */
    public const HEADERS = [
        'assetid' => 'asset_ref',
        'machineserialnumber' => 'asset_ref',
        'serialnumber' => 'asset_ref',
        'maker' => 'maker',
        'manufacturer' => 'maker',
        'assemblyno' => 'assembly_no',
        'assemblynumber' => 'assembly_no',
        'assemblygroup' => 'assembly_group',
        'pos' => 'position',
        'position' => 'position',
        'partnumber' => 'part_number',
        'partno' => 'part_number',
        'descriptionen' => 'description',
        'description' => 'description',
        'descriptionoriginal' => 'description_original',
        'qty' => 'quantity',
        'quantity' => 'quantity',
        'unit' => 'unit',
        'categoryproposed' => 'category',
        'category' => 'category',
        'spareclass' => 'spare_class',
        'failurecharacteristic' => 'failure_characteristic',
        'lifecycles' => 'rated_life',
        'life' => 'rated_life',
        'processunit' => 'process_unit',
        'electricaltag' => 'electrical_tag',
        'sourcedocument' => 'source_document',
        'page' => 'source_page',
        'note' => 'note',
        'notes' => 'note',
        'critical' => 'is_critical',
        'stockonhand' => 'quantity_on_hand',
        'onhand' => 'quantity_on_hand',
        'minstock' => 'min_stock',
        'minimumstock' => 'min_stock',
        'supplier' => 'supplier',
        'supplierpartnumber' => 'supplier_part_number',
        'leadtime' => 'lead_time',
    ];

    /** @var array<string, array{row: int, columns: array<string, string>}> header found per file */
    private static array $headerCache = [];

    public function __construct(private SparePartCatalogService $catalog)
    {
    }

    /**
     * @param  array{site_id?: int|null, actor_id?: int|null, critical?: bool|int|string|null}  $options
     * @return array{created: array<int, array{id: int, row: int}>, errors: array<int, array{row: int, message: string}>}
     */
    public function import(string $filePath, array $options = [], ?int $chunkStartRow = null, ?int $chunkEndRow = null): array
    {
        $siteId = isset($options['site_id']) ? (int) $options['site_id'] : null;
        if ($siteId === null) {
            return ['created' => [], 'errors' => [['row' => 0, 'message' => 'Choose the site the machines are at.']]];
        }
        $userId = isset($options['actor_id']) ? (int) $options['actor_id'] : null;
        $allCritical = filter_var($options['critical'] ?? false, FILTER_VALIDATE_BOOL);

        $header = $this->header($filePath);
        if (! isset($header['columns']['asset_ref'], $header['columns']['part_number'])) {
            return ['created' => [], 'errors' => [['row' => 1, 'message' => 'The sheet needs an "Asset ID" column and a "Part number" column.']]];
        }

        $spreadsheet = $this->loadSpreadsheetRows($filePath, self::SHEET_NAME, $chunkStartRow, $chunkEndRow);
        $sheet = $spreadsheet->getSheetByName(self::SHEET_NAME) ?? $spreadsheet->getActiveSheet();
        [$fromRow, $toRow] = $this->rowLoopBounds($sheet->getHighestDataRow(), $header['row'] + 1, $chunkStartRow, $chunkEndRow);
        $fromRow = max($fromRow, $header['row'] + 1);

        $machines = [];
        $created = [];
        $errors = [];
        for ($row = $fromRow; $row <= $toRow; $row++) {
            $data = [];
            foreach ($header['columns'] as $field => $column) {
                $data[$field] = $this->getCellValue($sheet, $column . $row);
            }
            if ($this->isEmptyRow(array_values($data))) {
                continue;
            }

            $ref = $this->trimCell($data['asset_ref'] ?? '');
            if ($ref === '') {
                $errors[] = ['row' => $row, 'message' => 'Asset ID is empty.'];

                continue;
            }
            $machines[$ref] ??= Asset::query()->where('site_id', $siteId)->where('serial_number', $ref)
                ->first(['id', 'site_id', 'asset_domain', 'serial_number']);
            $machine = $machines[$ref];
            if ($machine === null) {
                $errors[] = ['row' => $row, 'message' => 'No asset with serial number "' . $ref . '" at this site.'];

                continue;
            }
            if ((int) $machine->asset_domain !== AssetDomainEnum::INDUSTRIAL) {
                $errors[] = ['row' => $row, 'message' => 'Asset "' . $ref . '" is not an Industrial machine.'];

                continue;
            }

            try {
                [$values, $warnings] = $this->clean($data, $allCritical);
                $placeId = $this->saveRow($machine, $siteId, $values, $userId);
                $created[] = ['id' => $placeId, 'row' => $row];
                foreach ($warnings as $warning) {
                    $errors[] = ['row' => $row, 'message' => $warning];
                }
            } catch (ValidationException $e) {
                $errors[] = ['row' => $row, 'message' => implode(' ', $e->validator->errors()->all())];
            } catch (\Throwable $e) {
                report($e);
                $errors[] = ['row' => $row, 'message' => 'The row could not be saved.'];
            }
        }

        return ['created' => $created, 'errors' => $errors];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function saveRow(Asset $machine, int $siteId, array $values, ?int $userId): int
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($machine, $siteId, $values, $userId) {
            [$part] = $this->catalog->savePart($this->catalog->companyIdOf($machine), $values, $userId);
            [$place] = $this->catalog->savePlace($machine, $part, $values, $userId);
            $this->catalog->saveStock($part, $siteId, $values, $userId);
            if (($values['supplier'] ?? '') !== '') {
                $this->catalog->saveSupplier($part, (string) $values['supplier'], $values);
            }

            return (int) $place->id;
        });
    }

    /**
     * Cell values to field values. Text is kept as text; numbers are checked.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: list<string>} values, and warnings for the row
     */
    private function clean(array $data, bool $allCritical): array
    {
        $values = [];
        $warnings = [];
        foreach ($data as $field => $raw) {
            $values[$field] = $this->trimCell($raw);
        }

        $qty = $values['quantity'] ?? '';
        if ($qty !== '' && ! is_numeric($qty)) {
            // "as required" and the like: keep the words in the note, the number stays unknown.
            $values['note'] = trim(($values['note'] ?? '') . ' (Qty: ' . $qty . ')');
            $values['quantity'] = '';
        }

        foreach (['quantity_on_hand' => 'Stock on hand', 'min_stock' => 'Min stock'] as $field => $label) {
            $value = $values[$field] ?? '';
            if ($value !== '' && (! is_numeric($value) || (float) $value < 0)) {
                $warnings[] = $label . ' "' . $value . '" is not a number of 0 or more, so it was not saved.';
                $values[$field] = '';
            }
        }

        $critical = mb_strtolower($values['is_critical'] ?? '');
        $values['is_critical'] = $allCritical || in_array($critical, ['1', 'yes', 'y', 'true', 'x', 'critical'], true)
            ? true
            : ($critical === '' ? '' : false);

        foreach (['maker' => 150, 'part_number' => 100, 'category' => 100, 'spare_class' => 50,
            'failure_characteristic' => 100, 'rated_life' => 100, 'unit' => 20, 'assembly_no' => 100,
            'assembly_group' => 150, 'position' => 50, 'electrical_tag' => 150, 'process_unit' => 150,
            'source_page' => 50, 'supplier_part_number' => 100, 'lead_time' => 50] as $field => $max) {
            if (isset($values[$field]) && mb_strlen($values[$field]) > $max) {
                $values[$field] = mb_substr($values[$field], 0, $max);
            }
        }

        return [$values, $warnings];
    }

    /**
     * Find the header row (within the first 15 rows) and the column of each known header.
     *
     * @return array{row: int, columns: array<string, string>}
     */
    private function header(string $filePath): array
    {
        $key = $filePath . '|' . (@filemtime($filePath) ?: 0);
        if (isset(self::$headerCache[$key])) {
            return self::$headerCache[$key];
        }

        $sheetName = $this->resolveWorksheetName($filePath, self::SHEET_NAME);
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly([$sheetName]);
        $reader->setReadFilter(new class () implements IReadFilter {
            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return $row <= 15;
            }
        });
        /** @var Worksheet $sheet */
        $sheet = $reader->load($filePath)->getActiveSheet();
        $lastColumn = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), 60);

        $found = ['row' => 1, 'columns' => []];
        for ($row = 1; $row <= 15; $row++) {
            $columns = [];
            for ($col = 1; $col <= $lastColumn; $col++) {
                $letter = Coordinate::stringFromColumnIndex($col);
                $name = preg_replace('/[^a-z0-9]/', '', mb_strtolower($this->trimCell($sheet->getCell($letter . $row)->getValue())));
                $field = self::HEADERS[$name] ?? null;
                if ($field !== null && ! isset($columns[$field])) {
                    $columns[$field] = $letter;
                }
            }
            if (isset($columns['asset_ref'], $columns['part_number'])) {
                $found = ['row' => $row, 'columns' => $columns];

                break;
            }
        }

        return self::$headerCache[$key] = $found;
    }
}
