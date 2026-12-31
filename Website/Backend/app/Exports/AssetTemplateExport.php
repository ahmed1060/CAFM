<?php

namespace App\Exports;

use App\Enums\AssetCategoryLevelEnum;
use App\Enums\AssetStatusEnum;
use App\Enums\ServiceClassEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Services\AssetMaintenanceState;
use App\Support\TemplateSite;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AssetTemplateExport
{
    private const DATA_ROW_START = 2;

    private const DATA_ROW_END = 500;

    private const CATEGORIES_VALIDATION_MAX_ROWS = 5000;

    /**
     * Build assets template.
     *
     * @param  array{site_code?: string, site_name?: string, quantity?: int, site_id?: int|null}  $options  site_id lists only the categories that site uses (CC-27)
     */
    public function build(array $options = []): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $this->buildAssetsSheet($sheet);
        $this->maybePrepopulateSerials($sheet, $options);
        $this->buildCategoriesSheet($spreadsheet, $options['site_id'] ?? null);
        $this->buildOptionsSheet($spreadsheet);

        TemplateSite::mark($spreadsheet, $options['site_id'] ?? null);
        $tempPath = storage_path('app/temp/assets_template_' . uniqid() . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function buildAssetsSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setTitle('Assets');

        $headers = [
            'A1' => 'Serial Number (optional)',
            'B1' => 'Name (EN) *',
            'C1' => 'Name (AR) *',
            'D1' => 'Category (EN | AR) (optional - see Categories sheet)',
            'E1' => 'Manufacturer',
            'F1' => 'Model',
            'G1' => 'Location Details',
            'H1' => 'Installation Date (YYYY-MM-DD)',
            'I1' => 'Warranty Expiry (YYYY-MM-DD)',
            'J1' => 'Last Maintenance Date (YYYY-MM-DD)',
            'K1' => 'Next Maintenance Date (YYYY-MM-DD)',
            'L1' => 'Status (optional)',
            'M1' => 'Service (optional)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $sheet->getStyle('A1:M1')->getFont()->setBold(true);
        // Codes are text, so Excel keeps their leading zeros and doesn't turn long ones into 1.2E+12.
        foreach (['A', 'F'] as $column) {
            $sheet->getStyle($column . ':' . $column)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
        $sheet->freezePane('A2');

        $this->addCategoryValidation($sheet);
        $this->addStatusValidation($sheet);
        $this->addServiceClassValidation($sheet);
    }

    /**
     * Optionally prepopulate serial numbers.
     *
     * Preferred format when site_code is provided: SITECODE-YEAR-SEQ
     * Fallback format when site_code is missing: SITENAME-YEAR-SEQ
     *
     * @param  array{site_code?: string, site_name?: string, quantity?: int}  $options
     */
    private function maybePrepopulateSerials(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $options): void
    {
        $siteCode = isset($options['site_code']) && is_string($options['site_code'])
            ? trim($options['site_code'])
            : '';
        $siteName = isset($options['site_name']) && is_string($options['site_name'])
            ? trim($options['site_name'])
            : '';
        $quantity = isset($options['quantity']) ? (int) $options['quantity'] : 0;

        $prefix = '';

        if ($siteCode !== '') {
            $prefix = $this->normalizeSerialPart($siteCode);
        } elseif ($siteName !== '') {
            $prefix = $this->normalizeSerialPart($siteName);
            $quantity = 100;
        }

        if ($prefix === '') {
            // No generation context available, keep default empty template.
            return;
        }

        if ($quantity <= 0) {
            $quantity = 100;
        }

        // Clamp quantity to available rows.
        $maxRows = self::DATA_ROW_END - self::DATA_ROW_START + 1;
        $quantity = max(1, min($quantity, $maxRows));

        $year = date('Y');
        // After the numbers already given, or a second file for the same site would repeat the first one's.
        $start = "{$prefix}-{$year}-";
        $last = Asset::query()->where('serial_number', 'like', $start . '%')->pluck('serial_number')
            ->map(fn ($serial) => (int) substr((string) $serial, strlen($start)))->max() ?? 0;

        for ($i = 1; $i <= $quantity; $i++) {
            $row = self::DATA_ROW_START + $i - 1;
            $serial = $start . sprintf('%03d', $last + $i);
            $sheet->setCellValue('A' . $row, $serial);
        }
    }

    private function normalizeSerialPart(string $value): string
    {
        $normalized = preg_replace('/[^A-Za-z0-9]+/', '-', trim($value)) ?? '';
        $normalized = trim($normalized, '-');

        return strtoupper($normalized);
    }

    private function addCategoryValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $formula = sprintf('=Categories!$F$2:$F$%d', self::CATEGORIES_VALIDATION_MAX_ROWS);
        $validation = $this->createListValidation(
            $formula,
            'Select category label from the dropdown (see Categories sheet)'
        );

        $sheet->setDataValidation('D' . self::DATA_ROW_START . ':D' . self::DATA_ROW_END, $validation);
    }

    /** Under Maintenance comes from work orders, so a file can't set it (CC-53). */
    private function statusLabels(): array
    {
        return array_intersect_key(AssetStatusEnum::labels(), array_flip(AssetMaintenanceState::MANUAL_STATUSES));
    }

    private function addStatusValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $labels = array_values($this->statusLabels());
        $escapedLabels = array_map(static fn (string $label) => str_replace('"', '""', $label), $labels);
        $list = '"' . implode(',', $escapedLabels) . '"';

        $validation = $this->createListValidation($list, 'Select status label (see Options sheet for mapping)');
        $sheet->setDataValidation('L' . self::DATA_ROW_START . ':L' . self::DATA_ROW_END, $validation);
    }

    private function addServiceClassValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $labels = array_values(ServiceClassEnum::labels());
        $escapedLabels = array_map(static fn (string $label) => str_replace('"', '""', $label), $labels);
        $list = '"' . implode(',', $escapedLabels) . '"';

        $validation = $this->createListValidation($list, 'Select service class: Soft or Hard');
        $sheet->setDataValidation('M' . self::DATA_ROW_START . ':M' . self::DATA_ROW_END, $validation);
    }

    private function buildCategoriesSheet(Spreadsheet $spreadsheet, ?int $siteId): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Categories'));

        $levelLabels = AssetCategoryLevelEnum::labels();

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Level');
        $sheet->setCellValue('C1', 'Level (Label)');
        $sheet->setCellValue('D1', 'Name (EN)');
        $sheet->setCellValue('E1', 'Name (AR)');
        $sheet->setCellValue('F1', 'Label (EN | AR)');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);

        $categories = AssetCategory::query()->when($siteId, fn ($query) => $query->offeredAt([$siteId]))->orderBy('level')->orderBy('id')->get();
        $row = 2;
        foreach ($categories as $category) {
            $translations = $category->getTranslations('name');
            $nameEn = (string) ($translations['en'] ?? '');
            $nameAr = (string) ($translations['ar'] ?? '');
            $level = $category->level ?? null;
            $levelLabel = $level !== null ? ($levelLabels[$level] ?? (string) $level) : '';
            $sheet->setCellValue('A' . $row, $category->id);
            $sheet->setCellValue('B' . $row, $level);
            $sheet->setCellValue('C' . $row, $levelLabel);
            $sheet->setCellValue('D' . $row, $nameEn);
            $sheet->setCellValue('E' . $row, $nameAr);
            $sheet->setCellValue('F' . $row, trim($nameEn) . ' | ' . trim($nameAr));
            $row++;
        }

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
        $sheet->getColumnDimension('C')->setAutoSize(true);
        $sheet->getColumnDimension('D')->setAutoSize(true);
        $sheet->getColumnDimension('E')->setAutoSize(true);
        $sheet->getColumnDimension('F')->setAutoSize(true);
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

        $sheet->setCellValue('A1', 'Status (value stored in DB)');
        $sheet->setCellValue('B1', 'Label');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        $row = 2;
        foreach ($this->statusLabels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $label);
            $row++;
        }

        $row += 2;
        $sheet->setCellValue('A' . $row, 'Service Class (value stored in DB)');
        $sheet->setCellValue('B' . $row, 'Label');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row++;
        foreach (ServiceClassEnum::labels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $label);
            $row++;
        }

        $row += 2;
        $sheet->setCellValue('A' . $row, 'Category Level: 1=Category, 2=Sub Category, 3=Type (see Categories sheet).');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, 'Category: select the EN | AR label from the "Categories" sheet. Site: the one named on the last sheet; choose the same site when uploading.');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, 'Serial Number: when site_code and quantity are provided in request, serials are prefilled as SITECODE-YEAR-SEQ.');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
    }
}
