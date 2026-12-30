<?php

namespace App\Imports\Support;

use InvalidArgumentException;

class ImportChunkPlanner
{
    /**
     * Build inclusive row ranges for chunked import jobs.
     *
     * The workbook is read here once, row by row (SheetRows); the chunks read their rows from that.
     *
     * @return list<array{start: int, end: int}>
     */
    public function planChunks(string $absolutePath, string $type): array
    {
        $sheetConfig = config("imports.sheets.{$type}");

        if (! is_array($sheetConfig)) {
            throw new InvalidArgumentException('Unknown import batch type: ' . $type);
        }

        $sheetName = (string) ($sheetConfig['name'] ?? '');
        $startRow = (int) ($sheetConfig['start_row'] ?? 2);
        $chunkSize = max(1, (int) (config("imports.chunk_sizes.{$type}") ?? config('imports.chunk_size', 25)));

        $highestRow = SheetRows::highestRow($absolutePath, $sheetName);

        if ($highestRow < $startRow) {
            return [];
        }

        $chunks = [];

        for ($from = $startRow; $from <= $highestRow; $from += $chunkSize) {
            $chunks[] = [
                'start' => $from,
                'end' => min($from + $chunkSize - 1, $highestRow),
            ];
        }

        return $chunks;
    }
}
