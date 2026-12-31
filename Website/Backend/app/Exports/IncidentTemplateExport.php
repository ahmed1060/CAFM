<?php

namespace App\Exports;

use App\Enums\ContributingFactorEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\IncidentTypeEnum;
use App\Support\TemplateSite;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class IncidentTemplateExport
{
    private const DATA_ROW_START = 2;

    private const DATA_ROW_END = 500;

    /**
     * Build and return the Excel template as a downloadable file path.
     * Caller is responsible for deleting the temp file after sending the response.
     */
    public function build(?int $siteId = null): string
    {
        $spreadsheet = new Spreadsheet();
        $this->buildIncidentsSheet($spreadsheet->getActiveSheet());
        $this->buildOptionsSheet($spreadsheet);

        TemplateSite::mark($spreadsheet, $siteId);
        $tempPath = storage_path('app/temp/incidents_template_' . uniqid() . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function buildIncidentsSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setTitle('Incidents');

        $headers = [
            'A1' => 'Title *',
            'B1' => 'Type *',
            'C1' => 'Classification (only for type Other)',
            'D1' => 'Severity *',
            'E1' => 'Status (optional, defaults to Reported)',
            'F1' => 'Description',
            'G1' => 'Specific Location',
            'H1' => 'Injured/Affected Persons (comma-separated)',
            'I1' => 'Witnesses (comma-separated)',
            'J1' => 'Immediate Actions Taken',
            'K1' => 'Contributing Factors (comma-separated)',
            'L1' => 'Additional Comments',
            'M1' => 'Violation (0=No, 1=Yes)',
            'N1' => 'Escalation Required (0=No, 1=Yes)',
            'O1' => 'Occurred At (YYYY-MM-DD)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $sheet->getStyle('A1:O1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        $this->addTypeValidation($sheet);
        $this->addClassificationValidation($sheet);
        $this->addSeverityValidation($sheet);
        $this->addStatusValidation($sheet);
        $this->addViolationValidation($sheet);
        $this->addEscalationRequiredValidation($sheet);
    }

    private function addTypeValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $validation = $this->createListValidation(
            $this->enumLabelsList(IncidentTypeEnum::labels()),
            'Select incident type (see Options sheet)'
        );
        $sheet->setDataValidation('B' . self::DATA_ROW_START . ':B' . self::DATA_ROW_END, $validation);
    }

    private function addClassificationValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $validation = $this->createListValidation(
            $this->enumLabelsList(IncidentClassificationEnum::labels()),
            'Only for type Other. Every other type sets its own classification (see Options sheet)'
        );
        $sheet->setDataValidation('C' . self::DATA_ROW_START . ':C' . self::DATA_ROW_END, $validation);
    }

    private function addSeverityValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $validation = $this->createListValidation(
            $this->enumLabelsList(IncidentSeverityEnum::labels()),
            'Select severity label (see Options sheet)'
        );
        $sheet->setDataValidation('D' . self::DATA_ROW_START . ':D' . self::DATA_ROW_END, $validation);
    }

    private function addStatusValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $validation = $this->createListValidation(
            $this->enumLabelsList(IncidentStatusEnum::labels()),
            'Select status label (see Options sheet)'
        );
        $sheet->setDataValidation('E' . self::DATA_ROW_START . ':E' . self::DATA_ROW_END, $validation);
    }

    private function addViolationValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $validation = $this->createListValidation('"0,1"', '0 = No, 1 = Yes');
        $sheet->setDataValidation('M' . self::DATA_ROW_START . ':M' . self::DATA_ROW_END, $validation);
    }

    private function addEscalationRequiredValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $validation = $this->createListValidation('"0,1"', '0 = No, 1 = Yes');
        $sheet->setDataValidation('N' . self::DATA_ROW_START . ':N' . self::DATA_ROW_END, $validation);
    }

    /**
     * @param  array<int|string, string>  $labels
     */
    private function enumLabelsList(array $labels): string
    {
        $escaped = array_map(
            static fn (string $label) => str_replace('"', '""', $label),
            array_values($labels)
        );

        return '"' . implode(',', $escaped) . '"';
    }

    private function createListValidation(string $formula1, string $prompt): DataValidation
    {
        $validation = new DataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setFormula1($formula1);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(true);
        $validation->setShowInputMessage(true);
        $validation->setPromptTitle('Allowed values');
        $validation->setPrompt($prompt);
        $validation->setShowErrorMessage(true);
        $validation->setErrorTitle('Invalid value');
        $validation->setError('Choose a value from the dropdown list.');

        return $validation;
    }

    private function buildOptionsSheet(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Options'));

        $sheet->setCellValue('A1', 'Type (use label in template)');
        $sheet->setCellValue('B1', 'Classification it sets');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        $row = 2;
        $classificationLabels = IncidentClassificationEnum::labels();
        foreach (IncidentTypeEnum::classificationMap() as $type => $classification) {
            $sheet->setCellValue('A' . $row, $type);
            $sheet->setCellValue('B' . $row, $classificationLabels[$classification] ?? 'Fill in the Classification column');
            $row++;
        }

        $row++;
        $sheet->setCellValue('A' . $row, 'Classification (use label in template)');
        $sheet->setCellValue('B' . $row, 'DB value');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row++;
        foreach (IncidentClassificationEnum::labels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $label);
            $sheet->setCellValue('B' . $row, $value);
            $row++;
        }

        $row++;
        $sheet->setCellValue('A' . $row, 'Severity (use label in template)');
        $sheet->setCellValue('B' . $row, 'DB value');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row++;
        foreach (IncidentSeverityEnum::labels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $label);
            $sheet->setCellValue('B' . $row, $value);
            $row++;
        }

        $row++;
        $sheet->setCellValue('A' . $row, 'Status (use label in template)');
        $sheet->setCellValue('B' . $row, 'DB value');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row++;
        foreach (IncidentStatusEnum::labels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $label);
            $sheet->setCellValue('B' . $row, $value);
            $row++;
        }

        $row++;
        $sheet->setCellValue('A' . $row, 'Contributing Factors (comma-separated labels in template)');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        foreach (ContributingFactorEnum::all() as $factor) {
            $sheet->setCellValue('A' . $row, $factor);
            $row++;
        }

        $row++;
        $sheet->setCellValue('A' . $row, 'Violation / Escalation: 0 = No, 1 = Yes');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
    }
}
