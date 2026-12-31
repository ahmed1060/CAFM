<?php

namespace App\Exports;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceClassEnum;
use App\Models\Checklist;
use App\Models\Department;
use App\Support\TemplateSite;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PpmPlanTemplateExport
{
    private const DATA_ROW_START = 2;

    private const DATA_ROW_END = 500;

    private const CHECKLISTS_VALIDATION_MAX_ROWS = 5000;

    /**
     * @param  int|null  $siteId  the site whose checklists and departments are listed; null for all of them
     */
    public function build(?int $siteId = null): string
    {
        $spreadsheet = new Spreadsheet();
        $this->buildPpmPlansSheet($spreadsheet->getActiveSheet());
        $this->buildChecklistsSheet($spreadsheet, $siteId);
        $this->buildDepartmentsSheet($spreadsheet, $siteId);
        $this->buildOptionsSheet($spreadsheet);

        TemplateSite::mark($spreadsheet, $siteId);
        $tempPath = storage_path('app/temp/ppm_plans_template_' . uniqid() . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function buildPpmPlansSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setTitle('PPM Plans');

        $headers = [
            'A1' => 'Plan Number (optional)',
            'B1' => 'Name (EN) *',
            'C1' => 'Name (AR) *',
            'D1' => 'Frequency *',
            'E1' => 'Status *',
            'F1' => 'Start Date (YYYY-MM-DD)',
            'G1' => 'Asset Serial Number (optional - text; matches asset serial number)',
            'H1' => 'Checklist ID (optional - select from dropdown; see Checklists sheet)',
            'I1' => 'Service (optional)',
            'J1' => 'Due Within Days (optional - days to finish after the PPM opens; empty = the due day itself)',
            'K1' => 'Department * (name or code, e.g. Maintenance or MNT)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $this->sanitizeForExcel($value));
        }

        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        // Codes are text, so Excel keeps their leading zeros and doesn't turn long ones into 1.2E+12.
        foreach (['A', 'G'] as $column) {
            $sheet->getStyle($column . ':' . $column)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
        $sheet->freezePane('A2');

        $this->addFrequencyValidation($sheet);
        $this->addStatusValidation($sheet);
        $this->addChecklistValidation($sheet);
        $this->addServiceClassValidation($sheet);
    }

    private function buildChecklistsSheet(Spreadsheet $spreadsheet, ?int $siteId): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Checklists'));

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Name (EN)');
        $sheet->setCellValue('C1', 'Name (AR)');
        $sheet->setCellValue('D1', 'Display (ID - EN | AR)');
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);

        $checklists = Checklist::query()
            ->when($siteId !== null, fn ($query) => $query->whereHas('sites', fn ($sites) => $sites->whereKey($siteId)))
            ->orderBy('id')
            ->get();
        $row = 2;
        foreach ($checklists as $checklist) {
            $translations = $checklist->getTranslations('name');
            $nameEn = (string) ($translations['en'] ?? '');
            $nameAr = (string) ($translations['ar'] ?? '');

            $sheet->setCellValue('A' . $row, $checklist->id);
            $sheet->setCellValue('B' . $row, $this->sanitizeForExcel($nameEn));
            $sheet->setCellValue('C' . $row, $this->sanitizeForExcel($nameAr));
            $sheet->setCellValue(
                'D' . $row,
                $this->sanitizeForExcel((string) $checklist->id . ' - ' . trim($nameEn) . ' | ' . trim($nameAr))
            );
            $row++;
        }

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
        $sheet->getColumnDimension('C')->setAutoSize(true);
        $sheet->getColumnDimension('D')->setAutoSize(true);
    }

    private function buildDepartmentsSheet(Spreadsheet $spreadsheet, ?int $siteId): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Departments'));
        foreach (['Name (EN)', 'Name (AR)', 'Code'] as $i => $heading) {
            $sheet->setCellValue([$i + 1, 1], $heading);
        }
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);

        $departments = Department::query()
            ->where('active', true)
            ->when($siteId !== null, fn ($query) => $query->whereHas('sites', fn ($sites) => $sites->whereKey($siteId)))
            ->orderBy('id')
            ->get();
        $row = 2;
        foreach ($departments as $department) {
            $name = $department->getTranslations('name');
            foreach ([$name['en'] ?? '', $name['ar'] ?? '', (string) $department->code] as $i => $value) {
                $sheet->setCellValueExplicit([$i + 1, $row], $this->sanitizeForExcel($value), DataType::TYPE_STRING);
            }
            $row++;
        }
        foreach (['A', 'B', 'C'] as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // The name or the code may also be typed, as before.
        $validation = $this->createListValidation(sprintf('=Departments!$A$2:$A$%d', max(2, $row - 1)), 'Select the department (see the Departments sheet)', true);
        $validation->setShowErrorMessage(false);
        $spreadsheet->getSheet(0)->setDataValidation('K' . self::DATA_ROW_START . ':K' . self::DATA_ROW_END, $validation);
    }

    private function addFrequencyValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        // Use human-readable labels in the dropdown instead of numeric IDs.
        $labels = array_values(FrequencyEnum::labels());
        $escapedLabels = array_map(static fn (string $label) => str_replace('"', '""', $label), $labels);
        $list = '"' . implode(',', $escapedLabels) . '"';

        $validation = $this->createListValidation($list, 'Select frequency label (see Options sheet for mapping)');
        $sheet->setDataValidation('D' . self::DATA_ROW_START . ':D' . self::DATA_ROW_END, $validation);
    }

    private function addStatusValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        // Use human-readable labels in the dropdown instead of numeric IDs.
        $labels = array_values(PpmPlanStatusEnum::labels());
        $escapedLabels = array_map(static fn (string $label) => str_replace('"', '""', $label), $labels);
        $list = '"' . implode(',', $escapedLabels) . '"';

        $validation = $this->createListValidation($list, 'Select status label (see Options sheet for mapping)');
        $sheet->setDataValidation('E' . self::DATA_ROW_START . ':E' . self::DATA_ROW_END, $validation);
    }

    private function addChecklistValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        // Show checklist label as "ID - Name EN | Name AR"; importer extracts and stores ID.
        $formula = sprintf('=Checklists!$D$2:$D$%d', self::CHECKLISTS_VALIDATION_MAX_ROWS);
        $validation = $this->createListValidation(
            $formula,
            'Select checklist from dropdown (ID is extracted automatically).',
            true
        );

        $sheet->setDataValidation('H' . self::DATA_ROW_START . ':H' . self::DATA_ROW_END, $validation);
    }

    private function addServiceClassValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $labels = array_values(ServiceClassEnum::labels());
        $escapedLabels = array_map(static fn (string $label) => str_replace('"', '""', $label), $labels);
        $list = '"' . implode(',', $escapedLabels) . '"';

        $validation = $this->createListValidation($list, 'Select service class: Soft or Hard', true);
        $sheet->setDataValidation('I' . self::DATA_ROW_START . ':I' . self::DATA_ROW_END, $validation);
    }

    private function createListValidation(string $formula1, string $prompt, bool $allowBlank = false): DataValidation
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

    private function buildOptionsSheet(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Options'));

        $sheet->setCellValue('A1', 'Frequency (value stored in DB)');
        $sheet->setCellValue('B1', 'Label');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        $row = 2;
        foreach (FrequencyEnum::labels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $this->sanitizeForExcel($label));
            $row++;
        }

        $row += 2;
        $sheet->setCellValue('A' . $row, 'Status (value stored in DB)');
        $sheet->setCellValue('B' . $row, 'Label');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row++;
        foreach (PpmPlanStatusEnum::labels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $this->sanitizeForExcel($label));
            $row++;
        }

        $row += 2;
        $sheet->setCellValue('A' . $row, 'Service Class (value stored in DB)');
        $sheet->setCellValue('B' . $row, 'Label');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row++;
        foreach (ServiceClassEnum::labels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $this->sanitizeForExcel($label));
            $row++;
        }

        $row += 2;
        $sheet->setCellValue('A' . $row, 'Asset Serial Number: enter the asset serial number manually to link a specific asset (optional).');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, 'Site: the file is for the site named on its last sheet. Choose the same site when uploading it.');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, 'Checklist ID: select from dropdown in "PPM Plans" sheet column H (display shows EN/AR name; importer stores the ID).');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, 'Due Within Days (column J): optional whole number, 1 or more. Days to finish the PPM after it opens; it is overdue from the next day. 1 or empty = the due day itself. At most: Daily 1, Weekly 7, Monthly 30, Quarterly 90, Yearly 365. Suggested: Daily 1, Weekly 1, Monthly 3, Quarterly 9, Yearly 36.');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, 'Department (column K): required. The English or Arabic name, or the code, of a department that the upload site offers.');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, 'Assets are auto-linked from selected checklist categories (and all subcategories).');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
    }

    /**
     * Remove control characters that can corrupt XLSX XML payloads.
     */
    private function sanitizeForExcel(string $value): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    }
}
