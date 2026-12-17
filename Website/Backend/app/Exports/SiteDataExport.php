<?php

namespace App\Exports;

use App\Enums\ContractTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SiteTypeEnum;
use App\Enums\WorkingHoursTypeEnum;
use App\Models\Site;

class SiteDataExport
{
    /** Rows written by the last build(), header not counted. */
    public int $rowsWritten = 0;

    /**
     * @param  iterable<int, Site>  $sites
     */
    public function build(iterable $sites): string
    {
        // P1-39 (PERF-09): rows stream to disk, so a large export no longer sits in memory.
        $writer = new StreamingXlsxWriter('Sites');
        $this->rowsWritten = 0;

        $headers = [
            'ID',
            'Site Code',
            'Company ID',
            'Company Name',
            'Name (EN)',
            'Name (AR)',
            'Client Name (EN)',
            'Client Name (AR)',
            'Site Type (ID)',
            'Site Type',
            'Status (ID)',
            'Status',
            'Address (EN)',
            'Address (AR)',
            'City',
            'Country',
            'Latitude',
            'Longitude',
            'Site Manager ID',
            'Manager Email',
            'Contract Type (ID)',
            'Contract Type',
            'Working Hours Type (ID)',
            'Working Hours Type',
            'Working Hours Start',
            'Working Hours End',
            'Assets Count',
            'Active Assets Count',
            'Employees Count',
            'Open Requests Count',
            'Overdue PPM Count',
            'Created At',
            'Updated At',
        ];

        $writer->addRow($headers);
        foreach ($sites as $site) {
            $writer->addRow(array_map([SpreadsheetCellValue::class, 'forExport'], $this->rowFromSite($site)));
            $this->rowsWritten++;
        }

        return $writer->closeAndSave(storage_path('app/temp/sites_data_export_' . uniqid('', true) . '.xlsx'));
    }

    /**
     * @return array<int, mixed>
     */
    private function rowFromSite(Site $site): array
    {
        $company = $site->relationLoaded('company') ? $site->company : null;
        $manager = $site->relationLoaded('manager') ? $site->manager : null;

        $siteType = $site->site_type;
        $status = $site->status;
        $contractType = $site->contract_type;
        $whType = $site->working_hours_type;

        $whStart = $site->working_hours_start;
        $whEnd = $site->working_hours_end;
        if ($whStart instanceof \DateTimeInterface) {
            $whStart = $whStart->format('H:i');
        }
        if ($whEnd instanceof \DateTimeInterface) {
            $whEnd = $whEnd->format('H:i');
        }

        return [
            $site->id,
            $site->site_code,
            $site->company_id,
            $company?->name,
            $site->getTranslation('name', 'en', false) ?? '',
            $site->getTranslation('name', 'ar', false) ?? '',
            $site->getTranslation('client_name', 'en', false) ?? '',
            $site->getTranslation('client_name', 'ar', false) ?? '',
            $siteType,
            $this->siteTypeLabel($siteType),
            $status,
            $this->siteStatusLabel($status),
            $site->getTranslation('address', 'en', false) ?? '',
            $site->getTranslation('address', 'ar', false) ?? '',
            $site->city,
            $site->country,
            $site->latitude,
            $site->longitude,
            $site->site_manager_id,
            $manager?->email,
            $contractType,
            $this->contractTypeLabel($contractType),
            $whType,
            $this->workingHoursTypeLabel($whType),
            $whStart,
            $whEnd,
            $site->assets_count ?? null,
            $site->active_assets_count ?? null,
            $site->employees_count ?? null,
            $site->open_requests_count ?? null,
            $site->overdue_ppm_count ?? null,
            $site->created_at?->format('Y-m-d H:i:s'),
            $site->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function siteTypeLabel(?int $v): string
    {
        return match ($v) {
            SiteTypeEnum::MALL => 'Mall',
            SiteTypeEnum::HOSPITAL => 'Hospital',
            SiteTypeEnum::RESIDENTIAL => 'Residential',
            SiteTypeEnum::COMMERCIAL => 'Commercial',
            SiteTypeEnum::INDUSTRIAL => 'Industrial',
            SiteTypeEnum::EDUCATIONAL => 'Educational',
            SiteTypeEnum::OFFICE => 'Office',
            default => '',
        };
    }

    private function siteStatusLabel(?int $v): string
    {
        return match ($v) {
            SiteStatusEnum::ACTIVE => 'Active',
            SiteStatusEnum::INACTIVE => 'Inactive',
            SiteStatusEnum::UNDER_MAINTENANCE => 'Under maintenance',
            SiteStatusEnum::PENDING_ONBOARDING => 'Pending Onboarding',
            default => '',
        };
    }

    private function contractTypeLabel(?int $v): string
    {
        return match ($v) {
            ContractTypeEnum::STANDARD_SUPPORT => 'Standard support',
            ContractTypeEnum::PREMIUM_SUPPORT => 'Premium support',
            ContractTypeEnum::BASIC_SUPPORT => 'Basic support',
            ContractTypeEnum::CUSTOM => 'Custom',
            default => '',
        };
    }

    private function workingHoursTypeLabel(?int $v): string
    {
        return match ($v) {
            WorkingHoursTypeEnum::HOURS_24 => '24 hours',
            WorkingHoursTypeEnum::SHIFT_BASED => 'Shift based',
            default => '',
        };
    }
}
