<?php

namespace App\Exports;

use App\Enums\CompanyIndustryEnum;
use App\Enums\CompanyTypeEnum;
use App\Models\Company;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CompanyExport
{
    /**
     * Build an Excel file of companies. Caller deletes the temp path after send.
     *
     * @param  iterable<int, Company>  $companies
     */
    public function build(iterable $companies): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Companies');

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

        $rows = [$headers];
        foreach ($companies as $company) {
            $rows[] = $this->rowFromCompany($company);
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

        $tempPath = storage_path('app/temp/companies_export_' . uniqid('', true) . '.xlsx');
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
