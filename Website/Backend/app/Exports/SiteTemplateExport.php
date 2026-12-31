<?php

namespace App\Exports;

use App\Enums\ContractTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SiteTypeEnum;
use App\Enums\WorkingHoursTypeEnum;
use App\Models\Company;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SiteTemplateExport
{
    private const DATA_ROW_START = 2;

    private const DATA_ROW_END = 500;

    /**
     * Build sites import template (Excel).
     *
     * @param  array{company_code?: string, company_name?: string, quantity?: int}  $options
     */
    public function build(array $options = []): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $this->buildSitesSheet($sheet);
        $this->maybePrepopulateSiteCodes($sheet, $options);
        $this->buildCompaniesSheet($spreadsheet);
        $this->buildOptionsSheet($spreadsheet);

        $tempPath = storage_path('app/temp/sites_template_' . uniqid('', true) . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function buildSitesSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setTitle('Sites');

        $headers = [
            'A1' => 'Site Code (optional)',
            'B1' => 'Name (EN) *',
            'C1' => 'Name (AR) *',
            'D1' => 'Client Name (EN)',
            'E1' => 'Client Name (AR)',
            'F1' => 'Site Type (optional)',
            'G1' => 'Status (optional)',
            'H1' => 'Address (EN)',
            'I1' => 'Address (AR)',
            'J1' => 'City',
            'K1' => 'Country',
            'L1' => 'Latitude',
            'M1' => 'Longitude',
            'N1' => 'Site Manager User ID (optional)',
            'O1' => 'Contract Type (optional)',
            'P1' => 'Working Hours Type (optional)',
            'Q1' => 'Working Hours Start (HH:mm)',
            'R1' => 'Working Hours End (HH:mm)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $sheet->getStyle('A1:R1')->getFont()->setBold(true);
        // Codes are text, so Excel keeps their leading zeros and doesn't turn long ones into 1.2E+12.
        foreach (['A'] as $column) {
            $sheet->getStyle($column . ':' . $column)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
        $sheet->freezePane('A2');

        $this->addSiteTypeValidation($sheet);
        $this->addStatusValidation($sheet);
        $this->addContractTypeValidation($sheet);
        $this->addWorkingHoursTypeValidation($sheet);
    }

    /**
     * Pre-fill site code column when company_code + quantity are provided (same idea as asset serials).
     *
     * @param  array{company_code?: string, company_name?: string, quantity?: int}  $options
     */
    private function maybePrepopulateSiteCodes(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $options): void
    {
        $companyCode = isset($options['company_code']) && is_string($options['company_code'])
            ? trim($options['company_code'])
            : '';
        $companyName = isset($options['company_name']) && is_string($options['company_name'])
            ? trim($options['company_name'])
            : '';
        $quantity = isset($options['quantity']) ? (int) $options['quantity'] : 0;

        $prefix = '';

        if ($companyCode !== '') {
            $prefix = $this->normalizeCodePart($companyCode);
        } elseif ($companyName !== '') {
            $prefix = $this->normalizeCodePart($companyName);
            $quantity = 100;
        }

        if ($prefix === '') {
            return;
        }

        if ($quantity <= 0) {
            $quantity = 100;
        }

        $maxRows = self::DATA_ROW_END - self::DATA_ROW_START + 1;
        $quantity = max(1, min($quantity, $maxRows));

        $yy = substr((string) date('Y'), -2);

        for ($i = 1; $i <= $quantity; $i++) {
            $row = self::DATA_ROW_START + $i - 1;
            $base = substr($prefix, 0, 5);
            $code = $base . $yy . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $sheet->setCellValue('A' . $row, substr($code, 0, 10));
        }
    }

    private function normalizeCodePart(string $value): string
    {
        $normalized = preg_replace('/[^A-Za-z0-9]+/', '-', trim($value)) ?? '';
        $normalized = trim($normalized, '-');

        return strtoupper(substr($normalized, 0, 10));
    }

    private function addSiteTypeValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $labels = array_values($this->siteTypeLabels());
        $list = '"' . implode(',', array_map(static fn (string $l) => str_replace('"', '""', $l), $labels)) . '"';
        $validation = $this->createListValidation($list, 'Select site type (see Options sheet)');
        $sheet->setDataValidation('F' . self::DATA_ROW_START . ':F' . self::DATA_ROW_END, $validation);
    }

    private function addStatusValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $labels = array_values($this->siteStatusLabels());
        $list = '"' . implode(',', array_map(static fn (string $l) => str_replace('"', '""', $l), $labels)) . '"';
        $validation = $this->createListValidation($list, 'Select status (see Options sheet)');
        $sheet->setDataValidation('G' . self::DATA_ROW_START . ':G' . self::DATA_ROW_END, $validation);
    }

    private function addContractTypeValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $labels = array_values($this->contractTypeLabels());
        $list = '"' . implode(',', array_map(static fn (string $l) => str_replace('"', '""', $l), $labels)) . '"';
        $validation = $this->createListValidation($list, 'Select contract type (see Options sheet)');
        $sheet->setDataValidation('O' . self::DATA_ROW_START . ':O' . self::DATA_ROW_END, $validation);
    }

    private function addWorkingHoursTypeValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $labels = array_values($this->workingHoursTypeLabels());
        $list = '"' . implode(',', array_map(static fn (string $l) => str_replace('"', '""', $l), $labels)) . '"';
        $validation = $this->createListValidation($list, 'Select working hours type (see Options sheet)');
        $sheet->setDataValidation('P' . self::DATA_ROW_START . ':P' . self::DATA_ROW_END, $validation);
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

    private function buildCompaniesSheet(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Companies'));

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Name');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);

        $row = 2;
        foreach (Company::query()->orderBy('name')->get(['id', 'name']) as $company) {
            $sheet->setCellValue('A' . $row, SpreadsheetCellValue::forExport($company->id));
            $sheet->setCellValue('B' . $row, SpreadsheetCellValue::forExport($company->name));
            $row++;
        }

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
    }

    private function buildOptionsSheet(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Options'));

        $sheet->setCellValue('A1', 'Reference: use company_id in the import form (multipart).');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        $row = 3;
        $sheet->setCellValue('A' . $row, 'Site type (DB value)');
        $sheet->setCellValue('B' . $row, 'Label');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row++;
        foreach ($this->siteTypeLabels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $label);
            $row++;
        }

        $row++;
        $sheet->setCellValue('A' . $row, 'Status (DB value)');
        $sheet->setCellValue('B' . $row, 'Label');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row++;
        foreach ($this->siteStatusLabels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $label);
            $row++;
        }

        $row++;
        $sheet->setCellValue('A' . $row, 'Contract type (DB value)');
        $sheet->setCellValue('B' . $row, 'Label');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row++;
        foreach ($this->contractTypeLabels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $label);
            $row++;
        }

        $row++;
        $sheet->setCellValue('A' . $row, 'Working hours type (DB value)');
        $sheet->setCellValue('B' . $row, 'Label');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row++;
        foreach ($this->workingHoursTypeLabels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $label);
            $row++;
        }

        $row += 2;
        $sheet->setCellValue('A' . $row, 'Site code: max 10 characters. Leave blank to auto-generate from Name (EN).');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
    }

    /**
     * @return array<int, string>
     */
    private function siteTypeLabels(): array
    {
        return [
            SiteTypeEnum::MALL => 'Mall',
            SiteTypeEnum::HOSPITAL => 'Hospital',
            SiteTypeEnum::RESIDENTIAL => 'Residential',
            SiteTypeEnum::COMMERCIAL => 'Commercial',
            SiteTypeEnum::INDUSTRIAL => 'Industrial',
            SiteTypeEnum::EDUCATIONAL => 'Educational',
            SiteTypeEnum::OFFICE => 'Office',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function siteStatusLabels(): array
    {
        return [
            SiteStatusEnum::ACTIVE => 'Active',
            SiteStatusEnum::INACTIVE => 'Inactive',
            SiteStatusEnum::UNDER_MAINTENANCE => 'Under maintenance',
            SiteStatusEnum::PENDING_ONBOARDING => 'Pending Onboarding',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function contractTypeLabels(): array
    {
        return [
            ContractTypeEnum::STANDARD_SUPPORT => 'Standard support',
            ContractTypeEnum::PREMIUM_SUPPORT => 'Premium support',
            ContractTypeEnum::BASIC_SUPPORT => 'Basic support',
            ContractTypeEnum::CUSTOM => 'Custom',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function workingHoursTypeLabels(): array
    {
        return [
            WorkingHoursTypeEnum::HOURS_24 => '24 hours',
            WorkingHoursTypeEnum::SHIFT_BASED => 'Shift based',
        ];
    }
}
