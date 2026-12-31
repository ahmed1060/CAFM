<?php

namespace App\Exports;

use App\Enums\UnitStatusEnum;
use App\Exports\Concerns\BuildsTranslatableLabels;
use App\Models\Building;
use App\Models\Floor;
use App\Support\TemplateSite;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class UnitTemplateExport
{
    use BuildsTranslatableLabels;

    private const DATA_ROW_START = 2;

    private const DATA_ROW_END = 500;

    private const REF_VALIDATION_MAX_ROWS = 5000;

    /**
     * @param  array{site_id?: int|null}  $options
     */
    public function build(array $options = []): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $this->buildUnitsSheet($sheet);
        $this->buildBuildingsSheet($spreadsheet, $options);
        $this->buildFloorsSheet($spreadsheet, $options);
        $this->buildOptionsSheet($spreadsheet);

        TemplateSite::mark($spreadsheet, $options['site_id'] ?? null);
        $tempPath = storage_path('app/temp/units_template_' . uniqid('', true) . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function buildUnitsSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setTitle('Units');

        $headers = [
            'A1' => 'Building * (select from dropdown)',
            'B1' => 'Floor (optional — leave empty for building-level unit)',
            'C1' => 'Name (EN) *',
            'D1' => 'Name (AR) *',
            'E1' => 'Description (EN)',
            'F1' => 'Description (AR)',
            'G1' => 'Unit Code',
            'H1' => 'Status (optional)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        // Codes are text, so Excel keeps their leading zeros and doesn't turn long ones into 1.2E+12.
        foreach (['G'] as $column) {
            $sheet->getStyle($column . ':' . $column)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
        $sheet->freezePane('A2');

        $buildingFormula = sprintf('=\'Buildings\'!$D$2:$D$%d', self::REF_VALIDATION_MAX_ROWS);
        $buildingValidation = $this->createListValidation($buildingFormula, 'Select building from dropdown (matched by name on import).', false);
        $sheet->setDataValidation('A' . self::DATA_ROW_START . ':A' . self::DATA_ROW_END, $buildingValidation);

        $floorFormula = sprintf('=\'Floors\'!$E$2:$E$%d', self::REF_VALIDATION_MAX_ROWS);
        $floorValidation = $this->createListValidation($floorFormula, 'Optional. Select floor by name or leave empty.', true);
        $sheet->setDataValidation('B' . self::DATA_ROW_START . ':B' . self::DATA_ROW_END, $floorValidation);

        $statusList = '"' . implode(',', array_map(
            static fn (string $l) => str_replace('"', '""', $l),
            array_values($this->statusLabels())
        )) . '"';
        $statusValidation = $this->createListValidation($statusList, 'Active or Inactive (defaults to Active if blank).', true);
        $sheet->setDataValidation('H' . self::DATA_ROW_START . ':H' . self::DATA_ROW_END, $statusValidation);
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

        foreach (['A', 'B', 'C', 'D'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    /**
     * @param  array{site_id?: int|null}  $options
     */
    private function buildFloorsSheet(Spreadsheet $spreadsheet, array $options): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Floors'));

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Building ID');
        $sheet->setCellValue('C1', 'Name (EN)');
        $sheet->setCellValue('D1', 'Name (AR)');
        $sheet->setCellValue('E1', 'Display (ID - EN | AR)');
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);

        $query = Floor::query()->with('building')->orderBy('id');
        if (! empty($options['site_id'])) {
            $query->whereHas('building', fn ($q) => $q->where('site_id', (int) $options['site_id']));
        }

        $row = 2;
        foreach ($query->get() as $floor) {
            $name = $this->translationPair($floor, 'name');
            $sheet->setCellValue('A' . $row, SpreadsheetCellValue::forExport($floor->id));
            $sheet->setCellValue('B' . $row, SpreadsheetCellValue::forExport($floor->building_id));
            $sheet->setCellValue('C' . $row, SpreadsheetCellValue::forExport($name['en']));
            $sheet->setCellValue('D' . $row, SpreadsheetCellValue::forExport($name['ar']));
            $sheet->setCellValue('E' . $row, SpreadsheetCellValue::forExport($this->displayLabel($floor->id, $name['en'], $name['ar'])));
            $row++;
        }

        foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function buildOptionsSheet(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Options'));

        $sheet->setCellValue('A1', 'The Buildings and Floors sheets list those of the site named on the last sheet; choose the same site when uploading.');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->setCellValue('A2', 'Floor is optional — leave blank to create a building-level unit (no floor).');
        $sheet->getStyle('A2')->getFont()->setBold(true);
        $sheet->setCellValue('A3', 'Building and Floor columns are matched by name (EN/AR). Any ID in the label is ignored.');
        $sheet->getStyle('A3')->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setAutoSize(true);
    }

    /**
     * @return array<int, string>
     */
    private function statusLabels(): array
    {
        return [
            UnitStatusEnum::ACTIVE => 'Active',
            UnitStatusEnum::INACTIVE => 'Inactive',
        ];
    }

    private function createListValidation(string $formula1, string $prompt, bool $allowBlank): DataValidation
    {
        $validation = new DataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setFormula1($formula1);
        $validation->setAllowBlank($allowBlank);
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
