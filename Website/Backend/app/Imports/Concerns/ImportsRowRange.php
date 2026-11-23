<?php

namespace App\Imports\Concerns;

trait ImportsRowRange
{
    /**
     * Resolve inclusive row bounds for chunked or full-file import.
     *
     * @return array{0: int, 1: int}
     */
    protected function rowLoopBounds(
        int $highestRow,
        int $firstDataRow = 2,
        ?int $chunkStartRow = null,
        ?int $chunkEndRow = null,
    ): array {
        $fromRow = $chunkStartRow ?? $firstDataRow;
        $toRow = min($chunkEndRow ?? $highestRow, $highestRow);

        if ($fromRow > $toRow) {
            return [$fromRow, $fromRow - 1];
        }

        return [$fromRow, $toRow];
    }
}
