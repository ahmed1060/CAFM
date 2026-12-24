<?php

namespace App\Exports;

use App\Enums\AssetCategoryLevelEnum;
use App\Enums\FrequencyEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ChecklistTemplateExport
{
    private const DATA_ROW_START = 2;

    private const DATA_ROW_END = 500;
    private const CATEGORIES_VALIDATION_MAX_ROWS = 5000;

    private const ASSETS_VALIDATION_MAX_ROWS = 5000;

    /**
     * @param  array{site_id?: int|null}  $options
     */
    public function build(array $options = []): string
    {
        $spreadsheet = new Spreadsheet();
        $this->buildChecklistsSheet($spreadsheet->getActiveSheet());
        $this->buildCategoriesSheet($spreadsheet, $options['site_id'] ?? null);
        $this->buildAssetsSheet($spreadsheet, $options);
        $this->buildOptionsSheet($spreadsheet);

        $tempPath = storage_path('app/temp/checklists_template_' . uniqid() . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function buildChecklistsSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setTitle('Checklists');

        $headers = [
            'A1' => 'Name (EN) *',
            'B1' => 'Name (AR) *',
            'C1' => 'Category (optional - select from dropdown; see Categories sheet)',
            'D1' => 'Frequency *',
            'E1' => 'Duration (e.g. 45 minutes)',
            'F1' => 'Safety Notes',
            'G1' => 'Asset Name (optional - EN | AR; see Assets sheet; for a specific asset only)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $this->sanitizeForExcel($value));
        }

        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        $this->addFrequencyValidation($sheet);
        $this->addCategoryValidation($sheet);
        $this->addAssetNameValidation($sheet);
    }

    private function addFrequencyValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $labels = array_values(FrequencyEnum::labels());
        $escapedLabels = array_map(static fn (string $label) => str_replace('"', '""', $label), $labels);
        $list = '"' . implode(',', $escapedLabels) . '"';

        $validation = $this->createListValidation($list, 'Select frequency label (see Options sheet for mapping)');
        $sheet->setDataValidation('D' . self::DATA_ROW_START . ':D' . self::DATA_ROW_END, $validation);
    }

    private function addCategoryValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        // Show labels as "ID - Name EN | Name AR"; importer extracts/stores only ID.
        $formula = sprintf('=Categories!$F$2:$F$%d', self::CATEGORIES_VALIDATION_MAX_ROWS);
        $validation = $this->createListValidation(
            $formula,
            'Select category from dropdown (ID is extracted automatically).',
            true
        );
        $sheet->setDataValidation('C' . self::DATA_ROW_START . ':C' . self::DATA_ROW_END, $validation);
    }

    private function addAssetNameValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $formula = sprintf('=Assets!$F$2:$F$%d', self::ASSETS_VALIDATION_MAX_ROWS);
        $validation = $this->createListValidation(
            $formula,
            'Select asset from dropdown (ID - EN | AR; importer stores asset ID).',
            true
        );
        $sheet->setDataValidation('G' . self::DATA_ROW_START . ':G' . self::DATA_ROW_END, $validation);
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
        $sheet->setCellValue('F1', 'Display (ID - EN | AR)');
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
            $sheet->setCellValue('D' . $row, $this->sanitizeForExcel($nameEn));
            $sheet->setCellValue('E' . $row, $this->sanitizeForExcel($nameAr));
            $sheet->setCellValue('F' . $row, $this->sanitizeForExcel((string) $category->id . ' - ' . trim($nameEn) . ' | ' . trim($nameAr)));
            $row++;
        }

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
        $sheet->getColumnDimension('C')->setAutoSize(true);
        $sheet->getColumnDimension('D')->setAutoSize(true);
        $sheet->getColumnDimension('E')->setAutoSize(true);
        $sheet->getColumnDimension('F')->setAutoSize(true);
    }

    /**
     * @param  array{site_id?: int|null}  $options
     */
    private function buildAssetsSheet(Spreadsheet $spreadsheet, array $options = []): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Assets'));

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Name (EN)');
        $sheet->setCellValue('C1', 'Name (AR)');
        $sheet->setCellValue('D1', 'Serial Number');
        $sheet->setCellValue('E1', 'Site');
        $sheet->setCellValue('F1', 'Display (ID - EN | AR)');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);

        $query = Asset::query()
            ->with('site:id,name,site_code')
            ->orderBy('id');

        if (! empty($options['site_id'])) {
            $query->where('site_id', (int) $options['site_id']);
        }

        $assets = $query->get();

        $row = 2;
        foreach ($assets as $asset) {
            $translations = $asset->getTranslations('name');
            $nameEn = (string) ($translations['en'] ?? '');
            $nameAr = (string) ($translations['ar'] ?? '');

            $siteLabel = '';
            if ($asset->site) {
                $siteTranslations = $asset->site->getTranslations('name');
                $siteName = (string) ($siteTranslations['en'] ?? $siteTranslations['ar'] ?? '');
                $siteCode = (string) ($asset->site->site_code ?? '');
                $siteLabel = trim($siteCode) !== '' && trim($siteName) !== ''
                    ? trim($siteCode) . ' - ' . trim($siteName)
                    : (trim($siteName) !== '' ? $siteName : $siteCode);
            }

            $sheet->setCellValue('A' . $row, $asset->id);
            $sheet->setCellValue('B' . $row, $this->sanitizeForExcel($nameEn));
            $sheet->setCellValue('C' . $row, $this->sanitizeForExcel($nameAr));
            $sheet->setCellValue('D' . $row, $this->sanitizeForExcel((string) ($asset->serial_number ?? '')));
            $sheet->setCellValue('E' . $row, $this->sanitizeForExcel($siteLabel));
            $sheet->setCellValue(
                'F' . $row,
                $this->sanitizeForExcel((string) $asset->id . ' - ' . trim($nameEn) . ' | ' . trim($nameAr))
            );
            $row++;
        }

        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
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

        $sheet->setCellValue('A1', 'Frequency (use number in template)');
        $sheet->setCellValue('B1', 'Label');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        $row = 2;
        foreach (FrequencyEnum::labels() as $value => $label) {
            $sheet->setCellValue('A' . $row, $value);
            $sheet->setCellValue('B' . $row, $this->sanitizeForExcel($label));
            $row++;
        }

        $row += 2;
        $sheet->setCellValue('A' . $row, 'Category: select from dropdown in column C (display shows EN/AR name; importer stores category ID).');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, 'Asset Name: optional. Use column G to assign this checklist to one specific asset (dropdown shows ID - EN | AR; see Assets sheet).');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue('A' . $row, 'Use either Category OR Asset Name — not both. Category applies to all assets under that category; asset name targets one asset.');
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
