<?php

namespace App\Exports;

use App\Enums\CompanyIndustryEnum;
use App\Enums\CompanyTypeEnum;
use App\Models\Company;

class CompanyExport
{
    /** Rows written by the last build(), header not counted. */
    public int $rowsWritten = 0;

    /**
     * Build an Excel file of companies. Caller deletes the temp path after send.
     *
     * @param  iterable<int, Company>  $companies
     */
    public function build(iterable $companies): string
    {
        // P1-39 (PERF-09): rows stream to disk, so a large export no longer sits in memory.
        $writer = new StreamingXlsxWriter('Companies');
        $this->rowsWritten = 0;

        $headers = [
            'ID',
            'Name',
            'Type (ID)',
            'Type',
            'Industry (ID)',
            'Industry',
            'Headquarters',
            'Contact Email',
            'Contact Phone',
            'Multi-site Management (0/1)',
            'Require SLA Configuration (0/1)',
            'Procurement Integration (0/1)',
            'Max Sites',
            'Max Assets',
            'Max Users',
            'Sites Count',
            'Assets Count',
            'Users Count',
            'Created At',
            'Updated At',
        ];

        $writer->addRow($headers);
        foreach ($companies as $company) {
            $writer->addRow(array_map([SpreadsheetCellValue::class, 'forExport'], $this->rowFromCompany($company)));
            $this->rowsWritten++;
        }

        return $writer->closeAndSave(storage_path('app/temp/companies_export_' . uniqid('', true) . '.xlsx'));
    }

    /**
     * @return array<int, mixed>
     */
    private function rowFromCompany(Company $company): array
    {
        $type = $company->type;
        $industry = $company->industry;
        $industryLabels = CompanyIndustryEnum::labels();

        $sitesCount = $company->sites_count ?? $company->sites()->count();
        $assetsCount = $company->assets_count ?? 0;
        $usersCount = $company->users_count ?? 0;

        return [
            $company->id,
            $company->name,
            $type,
            $this->typeLabel($type),
            $industry,
            $industry !== null ? ($industryLabels[$industry] ?? '') : '',
            $company->headquarters,
            $company->contact_email,
            $company->contact_phone,
            $company->enable_multi_site_management ? 1 : 0,
            $company->require_sla_configuration ? 1 : 0,
            $company->enable_procurement_integration ? 1 : 0,
            $company->max_sites,
            $company->max_assets,
            $company->max_users,
            $sitesCount,
            $assetsCount,
            $usersCount,
            $company->created_at?->format('Y-m-d H:i:s'),
            $company->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function typeLabel(?int $type): string
    {
        return match ($type) {
            CompanyTypeEnum::CORPORATION => 'Corporation',
            CompanyTypeEnum::LLC => 'LLC',
            CompanyTypeEnum::PARTNERSHIP => 'Partnership',
            CompanyTypeEnum::SOLE_PROPRIETORSHIP => 'Sole Proprietorship',
            CompanyTypeEnum::NON_PROFIT => 'Non-profit',
            CompanyTypeEnum::GOVERNMENT => 'Government',
            default => '',
        };
    }
}
