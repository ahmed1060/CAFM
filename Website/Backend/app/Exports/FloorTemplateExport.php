<?php

namespace App\Exports;

use App\Exports\Concerns\BuildsTranslatableLabels;
use App\Models\Building;
use App\Support\TemplateSite;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class FloorTemplateExport
{
    use BuildsTranslatableLabels;

    private const DATA_ROW_START = 2;

    private const DATA_ROW_END = 500;

    private const BUILDINGS_VALIDATION_MAX_ROWS = 5000;

    /**
     * @param  array{site_id?: int|null}  $options
     */
    public function build(array $options = []): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $this->buildFloorsSheet($sheet);
        $this->buildBuildingsSheet($spreadsheet, $options);
        $this->buildOptionsSheet($spreadsheet);

        TemplateSite::mark($spreadsheet, $options['site_id'] ?? null);
        $tempPath = storage_path('app/temp/floors_template_' . uniqid('', true) . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function buildFloorsSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setTitle('Floors');

        $headers = [
            'A1' => 'Building * (select from dropdown)',
            'B1' => 'Name (EN) *',
            'C1' => 'Name (AR) *',
            'D1' => 'Description (EN)',
            'E1' => 'Description (AR)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $sheet->getStyle('A1:E1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        $formula = sprintf('=\'Buildings\'!$D$2:$D$%d', self::BUILDINGS_VALIDATION_MAX_ROWS);
        $validation = $this->createListValidation($formula, 'Select building from dropdown (matched by name on import).');
        $sheet->setDataValidation('A' . self::DATA_ROW_START . ':A' . self::DATA_ROW_END, $validation);
    }

    /**
     * @param  array{site_id?: int|null}  $options
     */
    private function buildBuildingsSheet(Spreadsheet $spreadsheet, array $options): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Buildings'));

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Name (EN)');
        $sheet->setCellValue('C1', 'Name (AR)');
        $sheet->setCellValue('D1', 'Display (ID - EN | AR)');
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);

        $query = Building::query()->orderBy('id');
        if (! empty($options['site_id'])) {
            $query->where('site_id', (int) $options['site_id']);
        }

        $row = 2;
        foreach ($query->get() as $building) {
            $name = $this->translationPair($building, 'name');
            $sheet->setCellValue('A' . $row, SpreadsheetCellValue::forExport($building->id));
            $sheet->setCellValue('B' . $row, SpreadsheetCellValue::forExport($name['en']));
            $sheet->setCellValue('C' . $row, SpreadsheetCellValue::forExport($name['ar']));
            $sheet->setCellValue('D' . $row, SpreadsheetCellValue::forExport($this->displayLabel($building->id, $name['en'], $name['ar'])));
            $row++;
        }

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
        $sheet->getColumnDimension('C')->setAutoSize(true);
        $sheet->getColumnDimension('D')->setAutoSize(true);
    }

    private function buildOptionsSheet(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Options'));

        $sheet->setCellValue('A1', 'The Buildings sheet lists the buildings of the site named on the last sheet; choose the same site when uploading.');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->setCellValue('A2', 'Building column is matched by name (EN/AR). Any ID in the label is ignored.');
        $sheet->getStyle('A2')->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setAutoSize(true);
    }

    private function createListValidation(string $formula1, string $prompt): DataValidation
    {
        $validation = new DataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setFormula1($formula1);
        $validation->setAllowBlank(false);
        $validation->setShowDropDown(true);
        $validation->setShowInputMessage(true);
        $validation->setPromptTitle('Allowed values');
        $validation->setPrompt($prompt);
        $validation->setShowErrorMessage(true);
        $validation->setErrorTitle('Invalid value');
        $validation->setError('Choose a value from the dropdown list.');

        return $validation;
    }
}
