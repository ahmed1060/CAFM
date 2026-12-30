<?php

namespace App\Imports;

use App\Enums\AssetDomainEnum;
use App\Imports\Concerns\ImportsRowRange;
use App\Imports\Concerns\ReadsImportSpreadsheet;
use App\Imports\Support\XlsxRowStream;
use App\Models\Asset;
use App\Services\Industrial\SparePartCatalogService;
use App\Services\Industrial\StockService;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Spare parts file (V7, Industrial only): one row per part fitted at a place on a machine.
 *
 * Columns are found by their header name, in any order, so the client's own file loads as it is.
 * The sheet is the one named "Spare Parts" in any capitals, else the first sheet whose header has
 * an Asset ID and a Part number column. The Asset ID is the machine's own Asset ID field
 * (assets.asset_code) at the chosen site, not its serial number. An empty cell never wipes a value
 * already stored; stock and min stock go to the chosen site.
 *
 * A sheet can also be named (the "sheet" option, --sheet on the command). With "critical" on, a
 * workbook with more than one parts sheet must name it, so the whole list isn't marked critical.
 *
 * Speed: reading the workbook costs far more than saving rows, and each chunk of a queued import
 * used to read all of it again. The sheet's rows are now written once to a plain file in
 * storage/app/import-cache, and every chunk reads its rows from there. An .xlsx sheet is read row
 * by row (XlsxRowStream), so a large sheet doesn't take gigabytes of memory.
 */
class SparePartTemplateImport
{
    use ImportsRowRange;
    use ReadsImportSpreadsheet;

    public const SHEET_NAME = 'Spare Parts';

    /** Rows read from the workbook at a time while its rows are written to the cache file. */
    private const BLOCK_ROWS = 5000;

    /** The file's units (lower case, no dots) => the units the screens offer. Others are kept as written. */
    public const UNITS = [
        'pc' => 'pcs', 'pcs' => 'pcs', 'pce' => 'pcs', 'pces' => 'pcs', 'piece' => 'pcs', 'pieces' => 'pcs',
        'stk' => 'pcs', 'stck' => 'pcs', 'st' => 'pcs', 'stück' => 'pcs', 'stueck' => 'pcs', 'ea' => 'pcs',
        'each' => 'pcs', 'no' => 'pcs', 'nos' => 'pcs', 'nr' => 'pcs', 'pz' => 'pcs', 'pzs' => 'pcs',
        'set' => 'set', 'sets' => 'set', 'kit' => 'set', 'satz' => 'set',
        // "MT" is metres in the V7 file (hoses, cord, chain, quantities like 0.33): a machine's parts
        // list doesn't hold tonnes. Mapped on that evidence; see docs/v7/WORKLOG.md, finding 4.
        'm' => 'm', 'mt' => 'm', 'mtr' => 'm', 'mtrs' => 'm', 'meter' => 'm', 'meters' => 'm', 'metre' => 'm', 'metres' => 'm', 'lfm' => 'm',
        'l' => 'l', 'ltr' => 'l', 'liter' => 'l', 'liters' => 'l', 'litre' => 'l', 'litres' => 'l',
        'kg' => 'kg', 'kgs' => 'kg', 'kilogram' => 'kg', 'kilograms' => 'kg',
    ];

    /** Header names (lower case, letters and digits only) => field. */
    public const HEADERS = [
        'assetid' => 'asset_ref',
        'machineassetid' => 'asset_ref',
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

    /** @var array<string, array{name: string, totalRows: int, found: bool}> sheet found per file */
    private static array $sheetCache = [];

    /** Changes when the cache file's format or the way it is read changes, so old files aren't reused. */
    private const CACHE_VERSION = 'stream-1';

    public function __construct(private SparePartCatalogService $catalog, private StockService $stock)
    {
    }

    /**
     * @param  array{site_id?: int|null, actor_id?: int|null, critical?: bool|int|string|null, sheet?: string|null}  $options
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
        $wanted = self::wantedSheet($options);

        $problem = self::sheetProblem($filePath, $wanted, $allCritical);
        if ($problem !== null) {
            return ['created' => [], 'errors' => [['row' => 0, 'message' => $problem]]];
        }

        $header = $this->header($filePath, $wanted);
        if (! isset($header['columns']['asset_ref'], $header['columns']['part_number'])) {
            return ['created' => [], 'errors' => [['row' => 1, 'message' => 'The sheet needs an "Asset ID" column and a "Part number" column.']]];
        }

        $machines = [];
        $created = [];
        $errors = [];
        $merged = [];
        foreach ($this->rows($filePath, $header, $wanted, $chunkStartRow, $chunkEndRow) as $row => $data) {

            $ref = $this->trimCell($data['asset_ref'] ?? '');
            if ($ref === '') {
                $errors[] = ['row' => $row, 'message' => 'Asset ID is empty.'];

                continue;
            }
            $machines[$ref] ??= Asset::query()->where('site_id', $siteId)->where('asset_code', $ref)
                ->first(['id', 'site_id', 'asset_domain', 'serial_number', 'asset_code']);
            $machine = $machines[$ref];
            if ($machine === null) {
                $errors[] = ['row' => $row, 'message' => 'No asset with Asset ID "' . $ref . '" at this site.'];

                continue;
            }
            if ((int) $machine->asset_domain !== AssetDomainEnum::INDUSTRIAL) {
                $errors[] = ['row' => $row, 'message' => 'Asset "' . $ref . '" is not an Industrial machine.'];

                continue;
            }

            try {
                [$values, $warnings] = $this->clean($data, $allCritical);
                [$placeId, $isNew, $stockKept] = $this->saveRow($machine, $siteId, $values, $userId);
                if ($stockKept) {
                    $warnings[] = 'The stock on hand was not changed: parts of this number were issued or received since, so the warehouse keeps it. Count it there if it is wrong.';
                }
                $created[] = ['id' => $placeId, 'row' => $row];
                if (! $isNew) {
                    $merged[] = $row;
                }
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

        if ($merged !== []) {
            // One line per chunk, so a file of thousands of rows doesn't bury the real errors.
            $errors[] = [
                'row' => $merged[0],
                'kind' => 'merged',
                'count' => count($merged),
                'message' => count($merged) . ' rows (from row ' . $merged[0] . ') went into a place already on the machine: the same part, assembly, group and position. Each one updated that place instead of adding a new one; its quantity replaced the earlier one.',
            ];
        }

        return ['created' => $created, 'errors' => $errors];
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array{0: int, 1: bool, 2: bool} the place, whether it was new, and whether the file's
     *                                         stock on hand was left out
     */
    private function saveRow(Asset $machine, int $siteId, array $values, ?int $userId): array
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($machine, $siteId, $values, $userId) {
            [$part] = $this->catalog->savePart($this->catalog->companyIdOf($machine), $values, $userId);
            [$place, $isNew] = $this->catalog->savePlace($machine, $part, $values, $userId);
            // An old file loaded again must not put back parts that were issued since.
            $stockKept = isset($values['quantity_on_hand']) && $this->stock->isInUse((int) $part->id, $siteId);
            if ($stockKept) {
                unset($values['quantity_on_hand']);
            }
            $this->catalog->saveStock($part, $siteId, $values, $userId, reason: StockService::REASON_PARTS_FILE);
            if (($values['supplier'] ?? '') !== '') {
                $this->catalog->saveSupplier($part, (string) $values['supplier'], $values);
            }

            return [(int) $place->id, $isNew, $stockKept];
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

        if (($values['unit'] ?? '') !== '') {
            $values['unit'] = self::unit($values['unit']);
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
    private function header(string $filePath, ?string $wanted = null): array
    {
        $key = self::fileKey($filePath, $wanted);
        if (isset(self::$headerCache[$key])) {
            return self::$headerCache[$key];
        }

        // Kept on disk too, so each queue worker doesn't read the workbook again just for the header.
        $saved = self::cacheDir() . '/spare-parts-' . sha1(implode('|', [realpath($filePath) ?: $filePath, @filemtime($filePath), @filesize($filePath), (string) $wanted, self::CACHE_VERSION])) . '.header.json';
        $found = json_decode((string) @file_get_contents($saved), true);
        if (! is_array($found) || ! isset($found['row'], $found['columns'], $found['sheet'])) {
            $sheet = self::sheetFor($filePath, $wanted);
            $found = $this->headerIn($filePath, $sheet['name']) + ['sheet' => $sheet];
            @file_put_contents($saved, json_encode($found), LOCK_EX);
        }
        self::$sheetCache[$key] = (array) $found['sheet'] + ['found' => true];

        return self::$headerCache[$key] = ['row' => (int) $found['row'], 'columns' => (array) $found['columns']];
    }

    private static function cacheDir(): string
    {
        $dir = (string) config('imports.row_cache_path', storage_path('app/import-cache'));
        if (! is_dir($dir)) {
            @mkdir($dir, 0770, true);
        }

        return $dir;
    }

    /** @param  array<string, mixed>  $options */
    public static function wantedSheet(array $options): ?string
    {
        $sheet = trim((string) ($options['sheet'] ?? ''));

        return $sheet === '' ? null : $sheet;
    }

    private static function fileKey(string $filePath, ?string $wanted): string
    {
        return $filePath . '|' . (@filemtime($filePath) ?: 0) . '|' . (string) $wanted;
    }

    private static function squash(string $name): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', mb_strtolower($name));
    }

    /**
     * Why the file can't be read as asked, or null: a named sheet that isn't there, or "critical"
     * on a workbook with more than one parts sheet and none named.
     */
    public static function sheetProblem(string $filePath, ?string $wanted, bool $critical): ?string
    {
        if ($wanted !== null) {
            return self::sheetFor($filePath, $wanted)['found']
                ? null
                : 'The file has no sheet named "' . $wanted . '". Its sheets: ' . implode(', ', self::sheetNames($filePath)) . '.';
        }
        if (! $critical) {
            return null;
        }
        $parts = self::partsSheets($filePath);
        if (count($parts) < 2) {
            return null;
        }

        return 'This file has ' . count($parts) . ' sheets of parts (' . implode(', ', array_column($parts, 'name'))
            . '). "Critical" marks every row of the sheet read, so choose the sheet that holds only the critical parts.';
    }

    /** @return list<string> */
    public static function sheetNames(string $filePath): array
    {
        return array_values(array_map(
            fn ($s) => (string) ($s['worksheetName'] ?? ''),
            IOFactory::createReaderForFile($filePath)->listWorksheetInfo($filePath),
        ));
    }

    /**
     * The sheets whose header has an Asset ID and a Part number column, in the file's order.
     *
     * @return list<array{name: string, totalRows: int, headerRow: int}>
     */
    public static function partsSheets(string $filePath): array
    {
        $import = app(self::class);
        $found = [];
        foreach (IOFactory::createReaderForFile($filePath)->listWorksheetInfo($filePath) as $s) {
            $header = $import->headerIn($filePath, (string) $s['worksheetName']);
            if (isset($header['columns']['asset_ref'], $header['columns']['part_number'])) {
                $found[] = ['name' => (string) $s['worksheetName'], 'totalRows' => (int) ($s['totalRows'] ?? 0), 'headerRow' => (int) $header['row']];
            }
        }

        return $found;
    }

    /**
     * The header of one sheet, looked for in its first 15 rows.
     *
     * @return array{row: int, columns: array<string, string>}
     */
    private function headerIn(string $filePath, string $sheetName): array
    {
        $cells = [];
        $stream = self::stream($filePath);
        if ($stream !== null) {
            foreach ($stream->rows($sheetName, 15) as $row => $values) {
                $cells[$row] = $values;
            }
        } else {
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
            for ($row = 1; $row <= 15; $row++) {
                for ($col = 1; $col <= $lastColumn; $col++) {
                    $letter = Coordinate::stringFromColumnIndex($col);
                    $cells[$row][$letter] = $sheet->getCell($letter . $row)->getValue();
                }
            }
        }

        $found = ['row' => 1, 'columns' => []];
        for ($row = 1; $row <= 15; $row++) {
            $columns = [];
            foreach ($cells[$row] ?? [] as $letter => $value) {
                if (XlsxRowStream::columnNumber((string) $letter) > 60) {
                    continue;
                }
                $field = self::HEADERS[self::squash($this->trimCell($value))] ?? null;
                if ($field !== null && ! isset($columns[$field])) {
                    $columns[$field] = (string) $letter;
                }
            }
            if (isset($columns['asset_ref'], $columns['part_number'])) {
                $found = ['row' => $row, 'columns' => $columns];

                break;
            }
        }

        return $found;
    }

    /** The row-by-row reader for an .xlsx file, or null for any other file (it is read the old way). */
    private static function stream(string $filePath): ?XlsxRowStream
    {
        try {
            return new XlsxRowStream($filePath);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * The parts sheet: the named one when a name is given (in any capitals and spacing), else the
     * one named "Spare Parts" in any capitals and spacing, else the first sheet whose header has an
     * Asset ID and a Part number column, else the first sheet. "found" is false only for a named
     * sheet that isn't in the file.
     *
     * @return array{name: string, totalRows: int, found: bool}
     */
    public static function sheetFor(string $filePath, ?string $wanted = null): array
    {
        $key = self::fileKey($filePath, $wanted);
        if (isset(self::$sheetCache[$key])) {
            return self::$sheetCache[$key];
        }

        $sheets = IOFactory::createReaderForFile($filePath)->listWorksheetInfo($filePath);
        $named = fn (string $name) => collect($sheets)->first(fn ($s) => self::squash((string) ($s['worksheetName'] ?? '')) === self::squash($name));
        if ($wanted !== null) {
            $found = $named($wanted);
            if ($found === null) {
                return ['name' => $wanted, 'totalRows' => 0, 'found' => false];
            }
        } else {
            $found = $named(self::SHEET_NAME);
            if ($found === null && count($sheets) > 1) {
                $first = self::partsSheets($filePath)[0] ?? null;
                $found = $first === null ? null : ['worksheetName' => $first['name'], 'totalRows' => $first['totalRows']];
            }
            $found ??= $sheets[0] ?? ['worksheetName' => self::SHEET_NAME, 'totalRows' => 0];
        }

        return self::$sheetCache[$key] = ['name' => (string) $found['worksheetName'], 'totalRows' => (int) ($found['totalRows'] ?? 0), 'found' => true];
    }

    /**
     * A file's unit in the screens' words: "Stk.", "PCS" and "piece" are pcs, "Satz" is set, and so on.
     * A unit not on the list is kept as written, so it shows as the file has it.
     */
    public static function unit(string $unit): string
    {
        $key = rtrim(mb_strtolower(trim($unit)), '.');

        return self::UNITS[$key] ?? trim($unit);
    }

    /**
     * The rows of the parts sheet in a row range, read from the cache file.
     *
     * @param  array{row: int, columns: array<string, string>}  $header
     * @return \Generator<int, array<string, string>>
     */
    private function rows(string $filePath, array $header, ?string $wanted, ?int $fromRow, ?int $toRow): \Generator
    {
        $fields = array_keys($header['columns']);
        $from = max($fromRow ?? 1, $header['row'] + 1);
        $to = $toRow ?? PHP_INT_MAX;

        $path = $this->rowsFile($filePath, $header, $wanted);
        $handle = fopen($path, 'r');

        try {
            // Jump close to the first row asked for, so a late chunk doesn't read the whole file.
            $offset = 0;
            foreach ((array) json_decode((string) @file_get_contents($path . '.index'), true) as [$indexRow, $indexOffset]) {
                if ($indexRow >= $from) {
                    break;
                }
                $offset = (int) $indexOffset;
            }
            fseek($handle, $offset);
            while (($line = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $row = (int) $line[0];
                if ($row < $from) {
                    continue;
                }
                if ($row > $to) {
                    break;
                }
                yield $row => array_combine($fields, array_slice(array_pad($line, count($fields) + 1, ''), 1, count($fields)));
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * Write the sheet's non-empty rows (header columns only) to a plain file once per uploaded
     * file. Chunks that run at the same time wait for the one that writes it.
     *
     * @param  array{row: int, columns: array<string, string>}  $header
     */
    private function rowsFile(string $filePath, array $header, ?string $wanted = null): string
    {
        $sheet = self::sheetFor($filePath, $wanted);
        $dir = self::cacheDir();
        $key = sha1(implode('|', [realpath($filePath) ?: $filePath, @filemtime($filePath), @filesize($filePath), $sheet['name'], json_encode($header), self::CACHE_VERSION]));
        $path = $dir . '/spare-parts-' . $key . '.csv';
        if (is_file($path)) {
            return $path;
        }

        $lock = fopen($path . '.lock', 'c');
        flock($lock, LOCK_EX);

        try {
            if (! is_file($path)) {
                $this->writeRowsFile($filePath, $sheet, $header, $path);
                foreach (glob($dir . '/spare-parts-*') ?: [] as $old) {
                    if (! str_starts_with($old, $path) && @filemtime($old) < time() - 2 * 86400) {
                        @unlink($old);
                    }
                }
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return $path;
    }

    /**
     * @param  array{name: string, totalRows: int}  $sheet
     * @param  array{row: int, columns: array<string, string>}  $header
     */
    private function writeRowsFile(string $filePath, array $sheet, array $header, string $path): void
    {
        $tmp = $path . '.' . getmypid() . '.tmp';
        $out = fopen($tmp, 'w');
        $index = [];
        $write = function (int $row, array $values) use ($out, &$index): void {
            if ($this->isEmptyRow($values)) {
                return;
            }
            if ($index === [] || $row - end($index)[0] >= 500) {
                $index[] = [$row, ftell($out)];
            }
            fputcsv($out, [$row, ...$values], ',', '"', '');
        };

        try {
            $stream = self::stream($filePath);
            if ($stream !== null) {
                $this->writeStreamed($stream, $sheet, $header, $write);
            } else {
                $this->writeInBlocks($filePath, $sheet, $header, $write);
            }
        } catch (\Throwable $e) {
            fclose($out);
            @unlink($tmp);

            throw $e;
        }
        fclose($out);
        file_put_contents($path . '.index', json_encode($index));
        rename($tmp, $path);
    }

    /**
     * An .xlsx sheet, read one row at a time.
     *
     * @param  array{name: string, totalRows: int}  $sheet
     * @param  array{row: int, columns: array<string, string>}  $header
     */
    private function writeStreamed(XlsxRowStream $stream, array $sheet, array $header, callable $write): void
    {
        $letters = array_flip(array_values($header['columns']));
        foreach ($stream->rows($sheet['name'], null, $letters) as $row => $cells) {
            if ($row <= $header['row']) {
                continue;
            }
            $values = [];
            foreach ($header['columns'] as $column) {
                $values[] = $this->trimCell($cells[$column] ?? null);
            }
            $write($row, $values);
        }
    }

    /**
     * Any other file (.xls), loaded a block of rows at a time.
     *
     * @param  array{name: string, totalRows: int}  $sheet
     * @param  array{row: int, columns: array<string, string>}  $header
     */
    private function writeInBlocks(string $filePath, array $sheet, array $header, callable $write): void
    {
        $letters = array_flip(array_values($header['columns']));
        for ($start = $header['row'] + 1; $start <= max($sheet['totalRows'], $header['row'] + 1); $start += self::BLOCK_ROWS) {
            $end = $start + self::BLOCK_ROWS - 1;
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly([$sheet['name']]);
            $reader->setReadFilter(new class ($start, $end, $letters) implements IReadFilter {
                /** @param  array<string, int>  $letters */
                public function __construct(private int $start, private int $end, private array $letters)
                {
                }

                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row >= $this->start && $row <= $this->end && isset($this->letters[$columnAddress]);
                }
            });
            $spreadsheet = $reader->load($filePath);
            $ws = $spreadsheet->getActiveSheet();
            $last = min($end, $ws->getHighestDataRow());
            for ($row = $start; $row <= $last; $row++) {
                $values = [];
                foreach ($header['columns'] as $column) {
                    $values[] = $this->trimCell($this->getCellValue($ws, $column . $row));
                }
                $write($row, $values);
            }
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $ws, $reader);
        }
    }

    /**
     * The sheet's rows read the old way, through PhpSpreadsheet. Kept for tests that check the
     * row-by-row reader gives the same cache file.
     *
     * @internal
     *
     * @param  array{name: string, totalRows: int}  $sheet
     * @param  array{row: int, columns: array<string, string>}  $header
     * @return list<array{0: int, 1: list<string>}>
     */
    public function rowsInBlocksForTest(string $filePath, array $sheet, array $header): array
    {
        $rows = [];
        $this->writeInBlocks($filePath, $sheet, $header, function (int $row, array $values) use (&$rows) {
            if (! $this->isEmptyRow($values)) {
                $rows[] = [$row, $values];
            }
        });

        return $rows;
    }

    /**
     * The same rows read by XlsxRowStream.
     *
     * @internal
     *
     * @param  array{name: string, totalRows: int}  $sheet
     * @param  array{row: int, columns: array<string, string>}  $header
     * @return list<array{0: int, 1: list<string>}>
     */
    public function rowsStreamedForTest(string $filePath, array $sheet, array $header): array
    {
        $rows = [];
        $this->writeStreamed(new XlsxRowStream($filePath), $sheet, $header, function (int $row, array $values) use (&$rows) {
            if (! $this->isEmptyRow($values)) {
                $rows[] = [$row, $values];
            }
        });

        return $rows;
    }
}
