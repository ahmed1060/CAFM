<?php

namespace App\Exports;

use App\Support\TemplateSite;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BuildingTemplateExport
{
    private const DATA_ROW_START = 2;

    private const DATA_ROW_END = 500;

    public function build(?int $siteId = null): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $this->buildBuildingsSheet($sheet);
        $this->buildOptionsSheet($spreadsheet);

        TemplateSite::mark($spreadsheet, $siteId);
        $tempPath = storage_path('app/temp/buildings_template_' . uniqid('', true) . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function buildBuildingsSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setTitle('Buildings');

        $headers = [
            'A1' => 'Name (EN) *',
            'B1' => 'Name (AR) *',
            'C1' => 'Description (EN)',
            'D1' => 'Description (AR)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $sheet->getStyle('A1:D1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
    }

    private function buildOptionsSheet(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Options'));

        $sheet->setCellValue('A1', 'Import: upload this file with multipart field file.');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->setCellValue('A2', 'All rows are created under the site named on the last sheet; choose the same site when uploading.');
        $sheet->getStyle('A2')->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setAutoSize(true);
    }
}
