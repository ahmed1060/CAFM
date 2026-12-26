<?php

namespace App\Exports;

use App\Models\SparePart;
use App\Models\SparePartSupplier;
use App\Services\Industrial\StockService;

/**
 * Warehouse, part 3 (step 5.1): a site's reorder list as an Excel file, to send to whoever buys.
 */
class ReorderListExport
{
    /** @param  iterable<SparePart>  $parts  with `stocks` of the site, the reserved quantity and `supplierLinks.supplier` */
    public function build(iterable $parts): string
    {
        $writer = new StreamingXlsxWriter('Reorder list');
        $writer->addRow([
            'Part number', 'Maker', 'Description', 'Unit', 'Shelf', 'On hand', 'Kept for work orders', 'Available',
            'Minimum', 'Missing to the minimum', 'Supplier', 'Supplier part number', 'Lead time', 'Other suppliers',
        ]);
        foreach ($parts as $part) {
            $stock = StockService::present($part);
            // The preferred supplier, or the first one known.
            $links = $part->supplierLinks->sortByDesc('is_preferred')->values();
            /** @var SparePartSupplier|null $main */
            $main = $links->first();
            $writer->addRow(array_map([SpreadsheetCellValue::class, 'forExport'], [
                $part->part_number,
                $part->maker,
                $part->description,
                $part->unit,
                $stock['location'],
                $stock['quantity_on_hand'],
                $stock['reserved'],
                $stock['available'],
                $stock['min_stock'],
                max(0, round((float) $stock['min_stock'] - (float) $stock['available'], 2)),
                $main?->supplier?->name,
                $main?->supplier_part_number,
                $main?->lead_time,
                $links->slice(1)->map(fn (SparePartSupplier $link) => $link->supplier?->name)->filter()->implode(', '),
            ]));
        }

        return $writer->closeAndSave(storage_path('app/temp/reorder_list_' . uniqid('', true) . '.xlsx'));
    }
}
