<?php

namespace Database\Seeders;

use App\Enums\ContractTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SiteTypeEnum;
use App\Enums\WorkingHoursTypeEnum;
use App\Models\Company;
use App\Models\Site;

class SiteSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $primaryCompany = Company::first();
        $secondaryCompany = Company::skip(1)->first() ?? $primaryCompany;

        if (! $primaryCompany) {
            $this->command?->warn('No companies found. Please run CompanySeeder first.');

            return;
        }

        $mall = Site::create([
            // Basic Information
            'company_id' => $primaryCompany->id,
            'name' => [
                'en' => 'Sample Mall',
                'ar' => 'مول تجريبي',
            ],
            'client_name' => [
                'en' => 'Mall Client',
                'ar' => 'عميل المول',
            ],
            'site_type' => SiteTypeEnum::MALL,
            'status' => SiteStatusEnum::ACTIVE,

            // Location
            'address' => [
                'en' => '123 Main Street',
                'ar' => '123 شارع الرئيسي',
            ],
            'city' => 'Cairo',
            'country' => 'Egypt',
            'latitude' => 30.0444200,
            'longitude' => 31.2357120,

            // Site Manager will be assigned after users are created

            // SLA Configuration
            'contract_type' => ContractTypeEnum::PREMIUM_SUPPORT,
            'working_hours_type' => WorkingHoursTypeEnum::HOURS_24,
            'working_hours_start' => '08:00:00',
            'working_hours_end' => '20:00:00',
        ]);

        $hospital = Site::create([
            // Basic Information
            'company_id' => $secondaryCompany->id,
            'name' => [
                'en' => 'Sample Hospital',
                'ar' => 'مستشفى تجريبي',
            ],
            'client_name' => [
                'en' => 'Hospital Client',
                'ar' => 'عميل المستشفى',
            ],
            'site_type' => SiteTypeEnum::HOSPITAL,
            'status' => SiteStatusEnum::ACTIVE,

            // Location
            'address' => [
                'en' => '456 Medical Avenue',
                'ar' => '456 شارع الطبي',
            ],
            'city' => 'Giza',
            'country' => 'Egypt',
            'latitude' => 30.0130560,
            'longitude' => 31.2088530,

            // Site Manager will be assigned after users are created

            // SLA Configuration
            'contract_type' => ContractTypeEnum::STANDARD_SUPPORT,
            'working_hours_type' => WorkingHoursTypeEnum::HOURS_24,
            'working_hours_start' => '00:00:00',
            'working_hours_end' => '23:59:59',
        ]);

        $this->command->info('Sample sites created successfully!');
        $this->command->info('');
        $this->command->info('=== Created Sites ===');
        $this->command->info('1. Sample Mall (Mall Client) - Cairo, Egypt');
        $this->command->info('2. Sample Hospital (Hospital Client) - Giza, Egypt');
        $this->command->info('');
        $this->command->info('Note: Site managers will be assigned after users are created.');
    }
}
