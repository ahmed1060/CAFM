<?php

namespace App\Exports;

use App\Enums\SafetyCategoryEnum;
use App\Enums\WorkPermitWorkTypeEnum;
use App\Models\WorkPermit;

class WorkPermitDataExport
{
    /** Rows written by the last build(), header not counted. */
    public int $rowsWritten = 0;

    /**
     * @param  iterable<int, WorkPermit>  $workPermits
     */
    public function build(iterable $workPermits): string
    {
        // P1-39 (PERF-09): rows stream to disk, so a large export no longer sits in memory.
        $writer = new StreamingXlsxWriter('Work Permits');
        $this->rowsWritten = 0;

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
            'Permit Type (ID)',
            'Permit Type',
        ];

        $writer->addRow($headers);
        foreach ($workPermits as $workPermit) {
            $writer->addRow(array_map([SpreadsheetCellValue::class, 'forExport'], $this->rowFromWorkPermit($workPermit)));
            $this->rowsWritten++;
        }

        return $writer->closeAndSave(storage_path('app/temp/work_permits_data_export_' . uniqid('', true) . '.xlsx'));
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
            $workPermit->work_type,
            WorkPermitWorkTypeEnum::labels()[$workPermit->work_type] ?? '',
        ];
    }
}
