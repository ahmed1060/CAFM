<?php

namespace App\Exports;

use App\Enums\WorkPermitWorkTypeEnum;
use App\Models\WorkPermit;
use App\Support\TemplateSite;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class WorkPermitTaskTemplateExport
{
    private const DATA_ROW_START = 2;

    private const DATA_ROW_END = 500;

    public function build(?int $siteId = null): string
    {
        $spreadsheet = new Spreadsheet();
        $this->buildTasksSheet($spreadsheet->getActiveSheet());
        $this->buildWorkPermitsSheet($spreadsheet, $siteId);
        $this->buildOptionsSheet($spreadsheet);

        TemplateSite::mark($spreadsheet, $siteId);
        $tempPath = storage_path('app/temp/work_permit_tasks_template_' . uniqid() . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function buildTasksSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setTitle('Work Permit Tasks');

        $headers = [
            'A1' => 'Work Permit ID *',
            'B1' => 'Work Type (optional; see Options sheet)',
            'C1' => 'Name (EN) *',
            'D1' => 'Name (AR) *',
            'E1' => 'Description',
            'F1' => 'Required (0=No, 1=Yes)',
            'G1' => 'Order (optional, integer)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        $this->addWorkTypeValidation($sheet);
        $this->addRequiredValidation($sheet);
    }

    private function addWorkTypeValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $list = implode(',', WorkPermitWorkTypeEnum::all());
        $validation = $this->createListValidation('"' . $list . '"', 'Select work type (see Options sheet for labels)');
        $sheet->setDataValidation('B' . self::DATA_ROW_START . ':B' . self::DATA_ROW_END, $validation);
    }

    private function addRequiredValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $validation = $this->createListValidation('"0,1"', '0 = No, 1 = Yes');
        $sheet->setDataValidation('F' . self::DATA_ROW_START . ':F' . self::DATA_ROW_END, $validation);
    }

    private function buildWorkPermitsSheet(Spreadsheet $spreadsheet, ?int $siteId): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Work Permits'));

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Checklist Number');
        $sheet->setCellValue('C1', 'Name');
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);

        $permits = WorkPermit::query()
            ->when($siteId !== null, fn ($query) => $query->where('site_id', $siteId))->orderBy('id')->get();
        $row = 2;
        foreach ($permits as $permit) {
            $sheet->setCellValue('A' . $row, $permit->id);
            $sheet->setCellValue('B' . $row, $permit->checklist_number);
            $sheet->setCellValue('C' . $row, is_string($permit->name) ? $permit->name : ($permit->name['en'] ?? ''));
            $row++;
        }

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
        $sheet->getColumnDimension('C')->setAutoSize(true);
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

        $sheet->setCellValue('A1', 'Work Type (use number in template)');
        $sheet->setCellValue('B1', 'Label');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        $row = 2;
        foreach (WorkPermitWorkTypeEnum::labels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $label);
            $row++;
        }

        $row += 2;
        $sheet->setCellValue('A' . $row, 'Work Permit ID: use ID from the "Work Permits" sheet.');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, 'Required: 0 = No, 1 = Yes (defaults to No if blank).');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
    }
}
