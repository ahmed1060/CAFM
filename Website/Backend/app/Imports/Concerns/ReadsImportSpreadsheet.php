<?php

namespace App\Imports\Concerns;

use App\Imports\Support\SheetRows;
use App\Services\ImportRowLedger;

trait ReadsImportSpreadsheet
{
    /** @var array<int, string> row number => content key, for the rows loaded last */
    private array $rowKeys = [];

    /** @var array<int, int> rows an earlier upload already imported */
    private array $alreadyImported = [];

    /**
     * The rows of a range, plus row 1 for the headers, at their own row numbers. The workbook itself
     * is read once per upload (SheetRows).
     */
    protected function loadSpreadsheetRows(
        string $filePath,
        string $sheetName,
        ?int $startRow = null,
        ?int $endRow = null
    ): \PhpOffice\PhpSpreadsheet\Spreadsheet {
        $this->rowKeys = SheetRows::keys($filePath, $sheetName, $startRow, $endRow);
        $this->alreadyImported = [];

        return SheetRows::load($filePath, $sheetName, $startRow, $endRow);
    }

    protected function resolveWorksheetName(string $filePath, string $preferredName): string
    {
        return SheetRows::sheetName($filePath, $preferredName);
    }

    protected function resolveWorksheetHighestRow(string $filePath, string $preferredName): int
    {
        return SheetRows::highestRow($filePath, $preferredName);
    }

    /**
     * Make a row's record once, however often the row is imported (ImportRowLedger).
     *
     * @param  array<string, mixed>  $options
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @param  callable(): array<string, mixed>  $create  makes the record and returns its line for the report
     * @return list<array<string, mixed>>  the line, or nothing when an earlier upload already imported the row
     */
    protected function importRowOnce(array $options, int $row, string $model, callable $create): array
    {
        [$outcome, $line] = app(ImportRowLedger::class)->once($options, $row, $this->rowKeys[$row] ?? null, $model, $create);
        if ($outcome === ImportRowLedger::ALREADY_IMPORTED) {
            $this->alreadyImported[] = $row;

            return [];
        }

        return [$line];
    }

    /**
     * Asked before a row is checked, so a row that is in already isn't refused for its own serial
     * number. A row this same import made before it was stopped goes to its report as made.
     *
     * @param  array<string, mixed>  $options
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @param  list<array<string, mixed>>  $created
     */
    protected function rowAlreadyImported(array $options, int $row, string $model, array &$created): bool
    {
        $done = app(ImportRowLedger::class)->find($options, $row, $this->rowKeys[$row] ?? null, $model);
        if ($done === null) {
            return false;
        }
        if ($done[0] === ImportRowLedger::ALREADY_IMPORTED) {
            $this->alreadyImported[] = $row;
        } else {
            $created[] = $done[1];
        }

        return true;
    }

    /**
     * One note for all the rows of this range that an earlier upload already imported.
     *
     * @return list<array{row: int, kind: string, count: int, message: string}>
     */
    protected function alreadyImportedNote(): array
    {
        if ($this->alreadyImported === []) {
            return [];
        }
        $count = count($this->alreadyImported);

        return [[
            'row' => $this->alreadyImported[0],
            'kind' => 'already_imported',
            'count' => $count,
            'message' => $count === 1
                ? 'Row ' . $this->alreadyImported[0] . ' was already imported earlier, so it was not added again.'
                : $count . ' rows (from row ' . $this->alreadyImported[0] . ') were already imported earlier, so they were not added again.',
        ]];
    }

    protected function getCellValue(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $coordinate): mixed
    {
        $cell = $sheet->getCell($coordinate);
        $value = $cell->getValue();
        if ($value instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            return $value->getPlainText();
        }

        return $value;
    }

    protected function isEmptyRow(array $rowData): bool
    {
        $trimmed = array_map(function ($v) {
            return is_scalar($v) ? trim((string) $v) : $v;
        }, $rowData);

        return implode('', $trimmed) === '';
    }

    protected function trimCell(mixed $v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }

    protected function toInt(mixed $v): ?int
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
     * Parse ID from numeric cell or dropdown label "ID - EN | AR".
     */
    protected function parseIdFromCell(mixed $raw): ?int
    {
        $int = $this->toInt($raw);
        if ($int !== null) {
            return $int;
        }

        $value = $this->trimCell($raw);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\s*(\d+)\s*-\s*/', $value, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Extract EN/AR names from a cell. Ignores any leading ID in "ID - EN | AR".
     * Supports: "ID - EN | AR", "EN | AR", or a single name.
     *
     * @return array{en: string, ar: string}|null
     */
    protected function parseNamesFromCell(mixed $raw): ?array
    {
        $value = $this->trimCell($raw);
        if ($value === '') {
            return null;
        }

        if ($this->toInt($raw) !== null || preg_match('/^\d+$/', $value) === 1) {
            return null;
        }

        $withoutId = trim((string) preg_replace('/^\s*\d+\s*-\s*/', '', $value));
        if ($withoutId === '') {
            return null;
        }

        if (str_contains($withoutId, '|')) {
            [$en, $ar] = array_map('trim', explode('|', $withoutId, 2));

            return [
                'en' => $en,
                'ar' => $ar,
            ];
        }

        return [
            'en' => $withoutId,
            'ar' => '',
        ];
    }

    /**
     * Resolve a record ID by translatable name (name->en / name->ar). Does not use IDs from labels.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>  $query
     * @param  array{en: string, ar: string}  $names
     */
    protected function resolveIdByTranslatableName($query, array $names, string $field = 'name'): ?int
    {
        $en = trim($names['en'] ?? '');
        $ar = trim($names['ar'] ?? '');

        if ($en === '' && $ar === '') {
            return null;
        }

        $query->where(function ($q) use ($field, $en, $ar) {
            if ($en !== '' && $ar !== '') {
                $q->where(function ($inner) use ($field, $en, $ar) {
                    $inner->where($field . '->en', $en)
                        ->orWhere($field . '->ar', $ar);
                });
            } elseif ($en !== '') {
                $q->where($field . '->en', $en)
                    ->orWhere($field . '->ar', $en);
            } else {
                $q->where($field . '->en', $ar)
                    ->orWhere($field . '->ar', $ar);
            }
        });

        $ids = $query->limit(2)->pluck('id');

        if ($ids->count() !== 1) {
            return null;
        }

        return (int) $ids->first();
    }

    /**
     * @return array{en: string, ar: string}
     */
    protected function mapNameColumns(string $en, string $ar): array
    {
        return [
            'en' => $en,
            'ar' => $ar,
        ];
    }

    /**
     * @return array{en: string, ar: string}|null
     */
    protected function mapDescriptionColumns(string $en, string $ar): ?array
    {
        if ($en === '' && $ar === '') {
            return null;
        }

        return [
            'en' => $en,
            'ar' => $ar,
        ];
    }
}
