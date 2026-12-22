<?php

namespace Database\Seeders;

use App\Enums\CompanyIndustryEnum;
use App\Enums\CompanyTypeEnum;
use App\Models\Company;

class CompanySeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        // Example logistics company (matching the UI screenshot concept)
        $deltaLogistics = Company::create([
            'name' => 'Delta Logistics Egypt',
            'type' => CompanyTypeEnum::LLC,
            'industry' => CompanyIndustryEnum::SUPPLY_CHAIN_WAREHOUSING,
            'headquarters' => 'Port Said Trade Zone, Egypt',
            'contact_email' => 'ahmed.mansour@deltalogistics.eg',
            'contact_phone' => '+20 2 2345 6789',
            'enable_multi_site_management' => true,
            'require_sla_configuration' => true,
            'enable_procurement_integration' => true,
            'max_sites' => 3,
            'max_assets' => 500,
            'max_users' => 100,
        ]);

        // A second sample company for variety
        $tameerFacilities = Company::create([
            'name' => 'Tameer Facilities Management',
            'type' => CompanyTypeEnum::CORPORATION,
            'industry' => CompanyIndustryEnum::REAL_ESTATE_COMMERCIAL, // Using closest match since Facilities Management not in enum
            'headquarters' => 'Cairo, Egypt',
            'contact_email' => 'info@tameer-fm.com',
            'contact_phone' => '+20 2 1234 5678',
            'enable_multi_site_management' => true,
            'require_sla_configuration' => true,
            'enable_procurement_integration' => false,
            'max_sites' => 10,
            'max_assets' => 5000,
            'max_users' => 500,
        ]);

        $this->command?->info('Sample companies created successfully!');
        $this->command?->info('');
        $this->command?->info('=== Created Companies ===');
        $this->command?->info("1. {$deltaLogistics->name}");
        $this->command?->info("2. {$tameerFacilities->name}");
    }
}
