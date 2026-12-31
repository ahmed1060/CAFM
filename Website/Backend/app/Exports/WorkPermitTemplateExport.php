<?php

namespace App\Exports;

use App\Enums\AssetCategoryLevelEnum;
use App\Enums\SafetyCategoryEnum;
use App\Enums\WorkPermitWorkTypeEnum;
use App\Models\AssetCategory;
use App\Support\TemplateSite;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class WorkPermitTemplateExport
{
    private const DATA_ROW_START = 2;

    private const DATA_ROW_END = 500;

    /**
     * @param  int|null  $siteId  list only the asset categories this site uses (CC-27)
     */
    public function build(?int $siteId = null): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $this->buildWorkPermitsSheet($sheet);
        $lastCategoryRow = $this->buildCategoriesSheet($spreadsheet, $siteId);
        $this->addAssetCategoryValidation($sheet, $lastCategoryRow);
        $this->buildOptionsSheet($spreadsheet);

        TemplateSite::mark($spreadsheet, $siteId);
        $tempPath = storage_path('app/temp/work_permits_template_' . uniqid() . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function buildWorkPermitsSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setTitle('Work Permits');

        $headers = [
            'A1' => 'Checklist Number (optional)',
            'B1' => 'Name *',
            'C1' => 'Description',
            'D1' => 'Safety Category *',
            'E1' => 'Mandatory (No/Yes)',
            'F1' => 'Last Updated (YYYY-MM-DD)',
            'G1' => 'Asset Category (optional - select from dropdown)',
            'H1' => 'Permit Type (select from dropdown)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        // Codes are text, so Excel keeps their leading zeros and doesn't turn long ones into 1.2E+12.
        foreach (['A'] as $column) {
            $sheet->getStyle($column . ':' . $column)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
        $sheet->freezePane('A2');

        $this->addCategoryValidation($sheet);
        $this->addMandatoryValidation($sheet);
        $this->addPermitTypeValidation($sheet);
    }

    private function addAssetCategoryValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $lastCategoryRow): void
    {
        if ($lastCategoryRow < self::DATA_ROW_START) {
            return;
        }

        $formula = sprintf('=Categories!$F$2:$F$%d', $lastCategoryRow);
        $validation = $this->createListValidation(
            $formula,
            'Select an asset category. All assets in that category and its subcategories will be linked.'
        );
        $sheet->setDataValidation('G' . self::DATA_ROW_START . ':G' . self::DATA_ROW_END, $validation);
    }

    private function addCategoryValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $validation = $this->createListValidation(
            $this->enumLabelsList(SafetyCategoryEnum::labels()),
            'Select a safety category'
        );
        $sheet->setDataValidation('D' . self::DATA_ROW_START . ':D' . self::DATA_ROW_END, $validation);
    }

    private function addMandatoryValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $validation = $this->createListValidation('"No,Yes"', 'Select No or Yes');
        $sheet->setDataValidation('E' . self::DATA_ROW_START . ':E' . self::DATA_ROW_END, $validation);
    }

    private function addPermitTypeValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $validation = $this->createListValidation(
            $this->enumLabelsList(WorkPermitWorkTypeEnum::labels()),
            'Select the kind of work this permit covers'
        );
        $sheet->setDataValidation('H' . self::DATA_ROW_START . ':H' . self::DATA_ROW_END, $validation);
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

    private function buildCategoriesSheet(Spreadsheet $spreadsheet, ?int $siteId): int
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Categories'));

        $levelLabels = AssetCategoryLevelEnum::labels();

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Level');
        $sheet->setCellValue('C1', 'Level (Label)');
        $sheet->setCellValue('D1', 'Name (EN)');
        $sheet->setCellValue('E1', 'Name (AR)');
        $sheet->setCellValue('F1', 'Display (ID - EN | AR)');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);

        $categories = AssetCategory::query()->when($siteId, fn ($query) => $query->offeredAt([$siteId]))->orderBy('level')->orderBy('id')->get();
        $row = 2;
        foreach ($categories as $category) {
            $translations = $category->getTranslations('name');
            $nameEn = $this->sanitizeForExcel((string) ($translations['en'] ?? ''));
            $nameAr = $this->sanitizeForExcel((string) ($translations['ar'] ?? ''));
            $level = $category->level ?? null;
            $levelLabel = $level !== null ? ($levelLabels[$level] ?? (string) $level) : '';
            $sheet->setCellValue('A' . $row, $category->id);
            $sheet->setCellValue('B' . $row, $level);
            $sheet->setCellValue('C' . $row, $levelLabel);
            $sheet->setCellValue('D' . $row, $nameEn);
            $sheet->setCellValue('E' . $row, $nameAr);
            $sheet->setCellValue(
                'F' . $row,
                $this->sanitizeForExcel((string) $category->id . ' - ' . trim($nameEn) . ' | ' . trim($nameAr))
            );
            $row++;
        }

        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $row - 1;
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

        $sheet->setCellValue('A1', 'Safety Category');
        $sheet->setCellValue('B1', 'Label');
        $sheet->setCellValue('D1', 'Permit Type');
        $sheet->setCellValue('E1', 'Label');
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);
        $row = 2;
        foreach (SafetyCategoryEnum::labels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $label);
            $row++;
        }

        $typeRow = 2;
        foreach (WorkPermitWorkTypeEnum::labels() as $value => $label) {
            $sheet->setCellValue('D' . $typeRow, $value);
            $sheet->setCellValue('E' . $typeRow, $label);
            $typeRow++;
        }

        $row = max($row, $typeRow) + 2;
        $sheet->setCellValue('A' . $row, 'Asset Category: select from the dropdown in column G (ID - EN | AR). Import stores the ID and links every asset in that category and its subcategories.');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
        $sheet->getColumnDimension('E')->setAutoSize(true);
    }

    private function sanitizeForExcel(string $value): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    }
}
