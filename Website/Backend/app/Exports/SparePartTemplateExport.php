<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Spare parts template: the same column names as the V7 parts file, read by name on import. */
class SparePartTemplateExport
{
    public const HEADERS = [
        'Asset ID *', 'Maker', 'Assembly no.', 'Assembly / group', 'Pos.', 'Part number *',
        'Description (EN) *', 'Description (original)', 'Qty', 'Unit', 'Category', 'Spare class',
        'Failure characteristic', 'Life (cycles)', 'Process unit', 'Electrical tag', 'Source document',
        'Page', 'Note', 'Critical', 'Stock on hand', 'Min stock', 'Supplier', 'Supplier part number', 'Lead time',
    ];

    public function build(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Spare Parts');
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->getStyle('A1:Y1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        // Asset ID, assembly, position, part numbers and tag are text, so Excel keeps their leading zeros.
        foreach (['A', 'C', 'E', 'F', 'P', 'X'] as $column) {
            $sheet->getStyle($column . ':' . $column)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }

        $help = $spreadsheet->createSheet();
        $help->setTitle('Read me');
        $help->fromArray([
            ['Asset ID: the machine\'s (or unit\'s, or component\'s) Asset ID saved in the system at the site you choose, not its serial number. Industrial machines only.'],
            ['A part is one maker\'s part number. The same part on many machines is one catalog part.'],
            ['Qty: how many are fitted at that place. Words such as "as required" go to the note.'],
            ['Critical: yes or no. Stock on hand and Min stock are for the site you choose.'],
            ['An empty cell never clears a value already stored. Empty stock means unknown, not zero.'],
        ], null, 'A1');
        $spreadsheet->setActiveSheetIndex(0);

        $path = storage_path('app/temp/spare_parts_template_' . uniqid('', true) . '.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
