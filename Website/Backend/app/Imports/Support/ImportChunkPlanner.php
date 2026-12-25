<?php

namespace App\Imports\Support;

use App\Enums\ImportBatchType;
use App\Imports\SparePartTemplateImport;
use InvalidArgumentException;

class ImportChunkPlanner
{
    /**
     * Build inclusive row ranges for chunked import jobs.
     *
     * The workbook is read here once, row by row (SheetRows); the chunks read their rows from that.
     *
     * @param  array<string, mixed>  $options  the batch's options (the parts file can name its sheet)
     * @return list<array{start: int, end: int}>
     */
    public function planChunks(string $absolutePath, string $type, array $options = []): array
    {
        $sheetConfig = config("imports.sheets.{$type}");

        if (! is_array($sheetConfig)) {
            throw new InvalidArgumentException('Unknown import batch type: ' . $type);
        }

        $sheetName = (string) ($sheetConfig['name'] ?? '');
        $startRow = (int) ($sheetConfig['start_row'] ?? 2);
        $chunkSize = max(1, (int) (config("imports.chunk_sizes.{$type}") ?? config('imports.chunk_size', 25)));

        // The parts file finds its sheet by name in any capitals, or by its header (SparePartTemplateImport).
        $highestRow = $type === ImportBatchType::SPARE_PARTS
            ? SparePartTemplateImport::sheetFor($absolutePath, SparePartTemplateImport::wantedSheet($options))['totalRows']
            : SheetRows::highestRow($absolutePath, $sheetName);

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
