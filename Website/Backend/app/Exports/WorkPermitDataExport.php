<?php

namespace App\Exports;

use App\Enums\SafetyCategoryEnum;
use App\Models\WorkPermit;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class WorkPermitDataExport
{
    /**
     * @param  iterable<int, WorkPermit>  $workPermits
     */
    public function build(iterable $workPermits): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Work Permits');

        $headers = [
            'ID',
            'Site ID',
            'Site Name EN',
            'Site Name AR',
            'Checklist Number',
            'Name',
            'Description',
            'Category (ID)',
            'Category',
            'Mandatory (0/1)',
            'Last Updated',
            'Assets Count',
            'Tasks Count',
            'Required Tasks Count',
            'Created By ID',
            'Created By Name',
            'Created At',
            'Updated At',
        ];

        $rows = [$headers];
        foreach ($workPermits as $workPermit) {
            $rows[] = $this->rowFromWorkPermit($workPermit);
        }

        $rows = array_map(
            fn (array $row) => array_map([SpreadsheetCellValue::class, 'forExport'], $row),
            $rows
        );

        $sheet->fromArray($rows, null, 'A1');

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle('A1:' . $lastCol . '1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        for ($i = 1; $i <= count($headers); $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        $tempPath = storage_path('app/temp/work_permits_data_export_' . uniqid('', true) . '.xlsx');
        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(false);
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * @return array<int, mixed>
     */
    private function rowFromWorkPermit(WorkPermit $workPermit): array
    {
        $categoryLabels = SafetyCategoryEnum::labels();
        $category = (int) ($workPermit->category ?? 0);
        $tasksCount = $workPermit->relationLoaded('tasks') ? $workPermit->tasks->count() : $workPermit->tasks()->count();
        $requiredTasksCount = $workPermit->relationLoaded('tasks')
            ? $workPermit->tasks->where('required', true)->count()
            : $workPermit->tasks()->where('required', true)->count();
        $assetsCount = $workPermit->relationLoaded('assets') ? $workPermit->assets->count() : $workPermit->assets()->count();

        $createdByName = '';
        if ($workPermit->relationLoaded('createdBy') && $workPermit->createdBy) {
            $createdByName = trim(
                implode(' ', array_filter([
                    $workPermit->createdBy->first_name ?? null,
                    $workPermit->createdBy->last_name ?? null,
                ]))
            );
        }

        $siteNameEn = '';
        $siteNameAr = '';
        if ($workPermit->relationLoaded('site') && $workPermit->site) {
            $siteNameEn = (string) ($workPermit->site->getTranslation('name', 'en', false) ?? '');
            $siteNameAr = (string) ($workPermit->site->getTranslation('name', 'ar', false) ?? '');
        }

        return [
            $workPermit->id,
            $workPermit->site_id,
            $siteNameEn,
            $siteNameAr,
            (string) ($workPermit->checklist_number ?? ''),
            (string) ($workPermit->name ?? ''),
            (string) ($workPermit->description ?? ''),
            $category ?: null,
            $categoryLabels[$category] ?? '',
            $workPermit->mandatory ? 1 : 0,
            $workPermit->last_updated?->format('Y-m-d H:i:s'),
            $assetsCount,
            $tasksCount,
            $requiredTasksCount,
            $workPermit->created_by,
            $createdByName,
            $workPermit->created_at?->format('Y-m-d H:i:s'),
            $workPermit->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
