<?php

namespace App\Exports;

use App\Models\Checklist;
use App\Models\ChecklistTaskGroup;
use App\Support\TemplateSite;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MaintenanceTaskTemplateExport
{
    private const DATA_ROW_START = 2;

    private const DATA_ROW_END = 500;

    private const CHECKLISTS_VALIDATION_MAX_ROWS = 5000;

    private const GROUPS_VALIDATION_MAX_ROWS = 5000;

    public function build(?int $siteId = null): string
    {
        $spreadsheet = new Spreadsheet();
        $this->buildMaintenanceTasksSheet($spreadsheet->getActiveSheet());
        $this->buildPpmChecklistsSheet($spreadsheet, $siteId);
        $this->buildTaskGroupsSheet($spreadsheet);
        $this->buildOptionsSheet($spreadsheet);

        TemplateSite::mark($spreadsheet, $siteId);
        $tempPath = storage_path('app/temp/maintenance_tasks_template_' . uniqid() . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private function buildMaintenanceTasksSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setTitle('Maintenance Tasks');

        $headers = [
            'A1' => 'Checklist * (select from dropdown)',
            'B1' => 'Name (EN) *',
            'C1' => 'Name (AR) *',
            'D1' => 'Description',
            'E1' => 'Required (0=No, 1=Yes)',
            'F1' => 'Order (optional, integer)',
            'G1' => 'Group (optional - select from dropdown)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        $this->addChecklistValidation($sheet);
        $this->addRequiredValidation($sheet);
        $this->addGroupValidation($sheet);
    }

    private function addChecklistValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $formula = sprintf('=\'PPM Checklists\'!$H$2:$H$%d', self::CHECKLISTS_VALIDATION_MAX_ROWS);
        $validation = $this->createListValidation(
            $formula,
            'Select checklist from dropdown. ID is extracted automatically; asset serial/name helps distinguish duplicates.'
        );
        $sheet->setDataValidation('A' . self::DATA_ROW_START . ':A' . self::DATA_ROW_END, $validation);
    }

    private function addRequiredValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $validation = $this->createListValidation('"0,1"', '0 = No, 1 = Yes');
        $sheet->setDataValidation('E' . self::DATA_ROW_START . ':E' . self::DATA_ROW_END, $validation);
    }

    private function addGroupValidation(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $formula = sprintf('=\'Task Groups\'!$D$2:$D$%d', self::GROUPS_VALIDATION_MAX_ROWS);
        $validation = $this->createListValidation(
            $formula,
            'Select group from dropdown (format: Group Name EN | Group Name AR). Leave blank for no group.'
        );
        $sheet->setDataValidation('G' . self::DATA_ROW_START . ':G' . self::DATA_ROW_END, $validation);
    }

    private function buildPpmChecklistsSheet(Spreadsheet $spreadsheet, ?int $siteId): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'PPM Checklists'));

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Name (EN)');
        $sheet->setCellValue('C1', 'Name (AR)');
        $sheet->setCellValue('D1', 'Asset Serial');
        $sheet->setCellValue('E1', 'Asset Name (EN)');
        $sheet->setCellValue('F1', 'Asset Name (AR)');
        $sheet->setCellValue('G1', 'Category (EN)');
        $sheet->setCellValue('H1', 'Display (ID - EN | AR · Asset/Category)');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);

        $checklists = Checklist::query()
            ->when($siteId !== null, fn ($query) => $query->whereHas('sites', fn ($sites) => $sites->whereKey($siteId)))
            ->with(['asset:id,name,serial_number', 'category:id,name'])
            ->orderBy('id')
            ->get();
        $row = 2;
        foreach ($checklists as $checklist) {
            $translations = $checklist->getTranslations('name');
            $nameEn = (string) ($translations['en'] ?? '');
            $nameAr = (string) ($translations['ar'] ?? '');

            $assetSerial = '';
            $assetNameEn = '';
            $assetNameAr = '';
            if ($checklist->asset) {
                $assetTranslations = $checklist->asset->getTranslations('name');
                $assetSerial = trim((string) ($checklist->asset->serial_number ?? ''));
                $assetNameEn = (string) ($assetTranslations['en'] ?? '');
                $assetNameAr = (string) ($assetTranslations['ar'] ?? '');
            }

            $categoryNameEn = '';
            if ($checklist->category) {
                $categoryTranslations = $checklist->category->getTranslations('name');
                $categoryNameEn = (string) ($categoryTranslations['en'] ?? '');
            }

            $display = $this->buildChecklistDisplayLabel(
                $checklist->id,
                $nameEn,
                $nameAr,
                $assetSerial,
                $assetNameEn,
                $assetNameAr,
                $categoryNameEn
            );

            $sheet->setCellValue('A' . $row, $checklist->id);
            $sheet->setCellValue('B' . $row, $this->sanitizeForExcel($nameEn));
            $sheet->setCellValue('C' . $row, $this->sanitizeForExcel($nameAr));
            $sheet->setCellValue('D' . $row, $this->sanitizeForExcel($assetSerial));
            $sheet->setCellValue('E' . $row, $this->sanitizeForExcel($assetNameEn));
            $sheet->setCellValue('F' . $row, $this->sanitizeForExcel($assetNameAr));
            $sheet->setCellValue('G' . $row, $this->sanitizeForExcel($categoryNameEn));
            $sheet->setCellValue('H' . $row, $this->sanitizeForExcel($display));
            $row++;
        }

        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'] as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }

    private function buildChecklistDisplayLabel(
        int $checklistId,
        string $nameEn,
        string $nameAr,
        string $assetSerial,
        string $assetNameEn,
        string $assetNameAr,
        string $categoryNameEn
    ): string {
        $base = (string) $checklistId . ' - ' . trim($nameEn) . ' | ' . trim($nameAr);

        if ($assetSerial !== '' || $assetNameEn !== '' || $assetNameAr !== '') {
            $assetLabel = $assetSerial !== '' ? $assetSerial : trim($assetNameEn);
            if ($assetNameEn !== '' && $assetSerial !== '') {
                $assetLabel = trim($assetSerial) . ' - ' . trim($assetNameEn);
            }
            if ($assetNameAr !== '') {
                $assetLabel .= ' | ' . trim($assetNameAr);
            }

            return $base . ' · Asset: ' . trim($assetLabel);
        }

        if ($categoryNameEn !== '') {
            return $base . ' · Category: ' . trim($categoryNameEn);
        }

        return $base;
    }

    private function buildTaskGroupsSheet(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->addSheet(new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Task Groups'));

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Name (EN)');
        $sheet->setCellValue('C1', 'Name (AR)');
        $sheet->setCellValue('D1', 'Display (EN | AR)');
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);

        $groups = ChecklistTaskGroup::query()->orderBy('order')->orderBy('id')->get();
        $row = 2;
        foreach ($groups as $group) {
            $translations = $group->getTranslations('name');
            $nameEn = trim((string) ($translations['en'] ?? ''));
            $nameAr = trim((string) ($translations['ar'] ?? ''));
            $display = $nameEn . ' | ' . $nameAr;

            $sheet->setCellValue('A' . $row, $group->id);
            $sheet->setCellValue('B' . $row, $this->sanitizeForExcel($nameEn));
            $sheet->setCellValue('C' . $row, $this->sanitizeForExcel($nameAr));
            $sheet->setCellValue('D' . $row, $this->sanitizeForExcel($display));
            $row++;
        }

        foreach (['A', 'B', 'C', 'D'] as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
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

        $sheet->setCellValue('A1', 'Checklist: select from dropdown in column A. Each checklist has a unique ID; when names repeat, use Asset Serial / Asset Name in the label.');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->setCellValue('A2', 'Required: 0 = No, 1 = Yes (defaults to Yes if blank).');
        $sheet->getStyle('A2')->getFont()->setBold(true);
        $sheet->setCellValue('A3', 'Group: optional. Select from dropdown in column G (format: Group Name EN | Group Name AR). Matched to existing groups; created if missing.');
        $sheet->getStyle('A3')->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setAutoSize(true);
    }

    /**
     * Remove control characters that can corrupt XLSX XML payloads.
     */
    private function sanitizeForExcel(string $value): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    }
}
