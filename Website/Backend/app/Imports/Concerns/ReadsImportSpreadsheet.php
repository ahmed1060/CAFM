<?php

namespace App\Imports\Concerns;

trait ReadsImportSpreadsheet
{
    /**
     * Load spreadsheet rows, optionally filtered to a row range to limit memory use.
     */
    protected function loadSpreadsheetRows(
        string $filePath,
        string $sheetName,
        ?int $startRow = null,
        ?int $endRow = null
    ): \PhpOffice\PhpSpreadsheet\Spreadsheet {
        $resolvedSheet = $this->resolveWorksheetName($filePath, $sheetName);
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly([$resolvedSheet]);

        if ($startRow !== null && $endRow !== null) {
            $reader->setReadFilter(new class($resolvedSheet, $startRow, $endRow) implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter
            {
                public function __construct(
                    private string $sheetName,
                    private int $startRow,
                    private int $endRow
                ) {
                }

                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    if ($worksheetName !== '' && $worksheetName !== $this->sheetName) {
                        return false;
                    }

                    // Keep row 1 available for header / first-data detection.
                    if ($row === 1) {
                        return true;
                    }

                    return $row >= $this->startRow && $row <= $this->endRow;
                }
            });
        }

        return $reader->load($filePath);
    }

    protected function resolveWorksheetName(string $filePath, string $preferredName): string
    {
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
        $worksheets = $reader->listWorksheetInfo($filePath);

        foreach ($worksheets as $worksheet) {
            if (($worksheet['worksheetName'] ?? '') === $preferredName) {
                return $preferredName;
            }
        }

        return (string) ($worksheets[0]['worksheetName'] ?? $preferredName);
    }

    protected function resolveWorksheetHighestRow(string $filePath, string $preferredName): int
    {
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
        $worksheets = $reader->listWorksheetInfo($filePath);

        foreach ($worksheets as $worksheet) {
            if (($worksheet['worksheetName'] ?? '') === $preferredName) {
                return (int) ($worksheet['totalRows'] ?? 0);
            }
        }

        return (int) ($worksheets[0]['totalRows'] ?? 0);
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
