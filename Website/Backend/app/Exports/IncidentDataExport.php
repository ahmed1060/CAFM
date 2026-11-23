<?php

namespace App\Exports;

use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Models\Incident;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class IncidentDataExport
{
    /**
     * @param  iterable<int, Incident>  $incidents
     */
    public function build(iterable $incidents): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Incidents');

        $headers = [
            'ID',
            'Incident Number',
            'Title',
            'Type',
            'Site ID',
            'Site Name EN',
            'Site Name AR',
            'Classification (ID)',
            'Classification',
            'Severity (ID)',
            'Severity',
            'Status (ID)',
            'Status',
            'Reported By ID',
            'Reported By Name',
            'Description',
            'Specific Location',
            'Violation (0/1)',
            'Escalation Required (0/1)',
            'Occurred At',
            'Media Count',
            'Created At',
            'Updated At',
        ];

        $rows = [$headers];
        foreach ($incidents as $incident) {
            $rows[] = $this->rowFromIncident($incident);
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

        $tempPath = storage_path('app/temp/incidents_data_export_' . uniqid('', true) . '.xlsx');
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
    private function rowFromIncident(Incident $incident): array
    {
        $classificationLabels = IncidentClassificationEnum::labels();
        $severityLabels = IncidentSeverityEnum::labels();
        $statusLabels = IncidentStatusEnum::labels();

        $siteNameEn = '';
        $siteNameAr = '';
        if ($incident->relationLoaded('site') && $incident->site) {
            $translations = $incident->site->getTranslations('name');
            $siteNameEn = isset($translations['en']) ? (string) $translations['en'] : '';
            $siteNameAr = isset($translations['ar']) ? (string) $translations['ar'] : '';
        }

        $reportedByName = '';
        if ($incident->relationLoaded('reportedBy') && $incident->reportedBy) {
            $reportedByName = trim(
                implode(' ', array_filter([
                    $incident->reportedBy->first_name ?? null,
                    $incident->reportedBy->last_name ?? null,
                ]))
            );
        }

        $classification = (int) ($incident->classification ?? 0);
        $severity = (int) ($incident->severity ?? 0);
        $status = (int) ($incident->status ?? 0);
        $mediaCount = $incident->relationLoaded('media') ? $incident->media->count() : $incident->media()->count();

        return [
            $incident->id,
            (string) ($incident->incident_number ?? ''),
            (string) ($incident->title ?? ''),
            (string) ($incident->type ?? ''),
            $incident->site_id,
            $siteNameEn,
            $siteNameAr,
            $classification ?: null,
            $classificationLabels[$classification] ?? '',
            $severity ?: null,
            $severityLabels[$severity] ?? '',
            $status ?: null,
            $statusLabels[$status] ?? '',
            $incident->reported_by_id,
            $reportedByName,
            (string) ($incident->description ?? ''),
            (string) ($incident->specific_location ?? ''),
            $incident->violation ? 1 : 0,
            $incident->escalation_required ? 1 : 0,
            $incident->occurred_at?->format('Y-m-d H:i:s'),
            $mediaCount,
            $incident->created_at?->format('Y-m-d H:i:s'),
            $incident->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
