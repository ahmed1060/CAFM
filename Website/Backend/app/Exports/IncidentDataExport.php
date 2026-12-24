<?php

namespace App\Exports;

use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Models\Incident;

class IncidentDataExport
{
    /** Rows written by the last build(), header not counted. */
    public int $rowsWritten = 0;

    /**
     * @param  iterable<int, Incident>  $incidents
     */
    public function build(iterable $incidents): string
    {
        // P1-39 (PERF-09): rows stream to disk, so a large export no longer sits in memory.
        $writer = new StreamingXlsxWriter('Incidents');
        $this->rowsWritten = 0;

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
            'Asset ID',
            'Asset Number',
            'Building',
            'Floor',
        ];

        $writer->addRow($headers);
        foreach ($incidents as $incident) {
            $writer->addRow(array_map([SpreadsheetCellValue::class, 'forExport'], $this->rowFromIncident($incident)));
            $this->rowsWritten++;
        }

        return $writer->closeAndSave(storage_path('app/temp/incidents_data_export_' . uniqid('', true) . '.xlsx'));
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
            $incident->asset_id,
            (string) ($incident->asset?->serial_number ?? ''),
            (string) ($incident->building?->getTranslation('name', 'en') ?? ''),
            (string) ($incident->floor?->getTranslation('name', 'en') ?? ''),
        ];
    }
}
