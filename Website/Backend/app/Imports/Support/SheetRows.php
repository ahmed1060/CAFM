<?php

namespace App\Imports\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use RuntimeException;

/**
 * The rows of one sheet of an uploaded import file, read from the workbook once.
 *
 * The first reader writes the sheet's non-empty rows to a plain file (one JSON line a row); the
 * jobs that import the file's chunks read their rows from it instead of opening the workbook again
 * (BE-14, PERF-05). Each row also gets a content key: the same for two rows with the same cells,
 * except that the second such row in a file counts as "the second one", so a file may repeat a row.
 */
final class SheetRows
{
    private const CACHE_VERSION = 1;

    /**
     * A workbook with only this sheet and the rows asked for (plus row 1), at their own row numbers.
     */
    public static function load(string $filePath, string $sheetName, ?int $fromRow = null, ?int $toRow = null): Spreadsheet
    {
        $path = self::path($filePath, $sheetName);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(self::info($path)['sheet'], false, false);

        foreach (self::lines($path, $fromRow, $toRow, true) as [$row, $cells]) {
            foreach ($cells as $letters => $value) {
                $sheet->setCellValueExplicit($letters . $row, $value, match (true) {
                    is_bool($value) => DataType::TYPE_BOOL,
                    is_int($value), is_float($value) => DataType::TYPE_NUMERIC,
                    default => DataType::TYPE_STRING,
                });
            }
        }

        return $spreadsheet;
    }

    /**
     * Row number => content key, for the rows in a range.
     *
     * @return array<int, string>
     */
    public static function keys(string $filePath, string $sheetName, ?int $fromRow = null, ?int $toRow = null): array
    {
        $keys = [];
        foreach (self::lines(self::path($filePath, $sheetName), $fromRow, $toRow) as [$row, , $key]) {
            $keys[$row] = $key;
        }

        return $keys;
    }

    /** The last row that holds something; 0 for an empty sheet. */
    public static function highestRow(string $filePath, string $sheetName): int
    {
        return self::info(self::path($filePath, $sheetName))['highest'];
    }

    /** The sheet with this name, or the file's first sheet when there is none. */
    public static function sheetName(string $filePath, string $sheetName): string
    {
        return self::info(self::path($filePath, $sheetName))['sheet'];
    }

    /** Removes the plain files made for an upload, once its import is over. */
    public static function forget(string $filePath): void
    {
        foreach (glob(self::dir() . '/rows-' . self::fileId($filePath) . '-*') ?: [] as $file) {
            @unlink($file);
        }
    }

    /**
     * @return \Generator<int, array{0: int, 1: array<string, string|int|float|bool>, 2: string}>
     */
    private static function lines(string $path, ?int $fromRow, ?int $toRow, bool $withFirstRow = false): \Generator
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('The import rows cannot be read.');
        }

        try {
            while (($line = fgets($handle)) !== false) {
                $row = (int) substr($line, 1, 12);
                if ($toRow !== null && $row > $toRow && ! ($withFirstRow && $row === 1)) {
                    break;
                }
                if ($fromRow !== null && $row < $fromRow && ! ($withFirstRow && $row === 1)) {
                    continue;
                }
                yield json_decode($line, true, 8, JSON_THROW_ON_ERROR);
            }
        } finally {
            fclose($handle);
        }
    }

    /** @return array{sheet: string, highest: int} */
    private static function info(string $path): array
    {
        return json_decode((string) file_get_contents($path . '.info'), true, 8, JSON_THROW_ON_ERROR);
    }

    /** The plain file for this upload and sheet; written if it isn't there, by one job at a time. */
    private static function path(string $filePath, string $sheetName): string
    {
        $path = self::dir() . '/rows-' . self::fileId($filePath) . '-' . substr(sha1($sheetName), 0, 12) . '.jsonl';
        if (is_file($path)) {
            return $path;
        }

        $lock = fopen($path . '.lock', 'c');
        flock($lock, LOCK_EX);

        try {
            clearstatcache(true, $path);
            if (! is_file($path)) {
                self::write($filePath, $sheetName, $path);
                foreach (glob(self::dir() . '/rows-*') ?: [] as $old) {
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

    private static function write(string $filePath, string $sheetName, string $path): void
    {
        [$sheet, $rows] = self::read($filePath, $sheetName);
        $tmp = $path . '.' . getmypid() . '.tmp';
        $out = fopen($tmp, 'w');
        $highest = 0;
        $seen = [];

        try {
            foreach ($rows as $row => $cells) {
                $cells = array_filter($cells, fn ($value) => is_string($value) ? trim($value) !== '' : $value !== null);
                if ($cells === []) {
                    continue;
                }
                $content = sha1(json_encode(
                    array_map(fn ($value) => trim((string) $value), $cells),
                    JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE
                ));
                $seen[$content] = ($seen[$content] ?? 0) + 1;
                $key = $content . ':' . $seen[$content];
                fwrite($out, json_encode([$row, $cells, $key], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
                $highest = $row;
            }
        } catch (\Throwable $e) {
            fclose($out);
            @unlink($tmp);

            throw $e;
        }

        fclose($out);
        file_put_contents($path . '.info', json_encode(['sheet' => $sheet, 'highest' => $highest], JSON_THROW_ON_ERROR));
        rename($tmp, $path);
    }

    /**
     * @return array{0: string, 1: iterable<int, array<string, string|int|float|bool|null>>}
     */
    private static function read(string $filePath, string $sheetName): array
    {
        try {
            $stream = new XlsxRowStream($filePath);
        } catch (\Throwable) {
            $stream = null; // .xls, or a workbook this reader can't open
        }
        if ($stream !== null) {
            $names = $stream->sheetNames();
            $sheet = in_array($sheetName, $names, true) ? $sheetName : $names[0];

            return [$sheet, $stream->rows($sheet)];
        }

        $reader = IOFactory::createReaderForFile($filePath);
        $names = array_map(fn ($info) => (string) $info['worksheetName'], $reader->listWorksheetInfo($filePath));
        $sheet = in_array($sheetName, $names, true) ? $sheetName : ($names[0] ?? $sheetName);

        return [$sheet, self::readWorkbook($filePath, $sheet)];
    }

    /**
     * @return \Generator<int, array<string, string|int|float|bool|null>>
     */
    private static function readWorkbook(string $filePath, string $sheetName): \Generator
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly([$sheetName]);
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        for ($row = 1; $row <= $sheet->getHighestDataRow(); $row++) {
            $cells = [];
            for ($column = 1; $column <= $lastColumn; $column++) {
                $letters = Coordinate::stringFromColumnIndex($column);
                if (! $sheet->cellExists($letters . $row)) {
                    continue;
                }
                $cell = $sheet->getCell($letters . $row);
                $value = $cell->isFormula() ? $cell->getOldCalculatedValue() : $cell->getValue();
                $cells[$letters] = $value instanceof RichText ? $value->getPlainText() : $value;
            }
            yield $row => $cells;
        }

        $spreadsheet->disconnectWorksheets();
    }

    private static function fileId(string $filePath): string
    {
        return sha1(implode('|', [realpath($filePath) ?: $filePath, @filemtime($filePath), @filesize($filePath), self::CACHE_VERSION]));
    }

    private static function dir(): string
    {
        $dir = (string) config('imports.row_cache_path');
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('The import cache folder cannot be made.');
        }

        return $dir;
    }
}
