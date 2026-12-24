<?php

namespace Database\Seeders;

use App\Enums\ServiceClassEnum;
use App\Models\Company;
use App\Models\Department;
use App\Support\MaintenanceDepartment;

class DepartmentSeeder extends DemoSeeder
{
    /** The demo departments of a company, by code. Maintenance is made by the app itself. */
    private const DEPARTMENTS = [
        'HK' => [
            'name' => ['en' => 'House Keeping', 'ar' => 'النظافة'],
            'description' => ['en' => 'Responsible for cleaning and sanitation services', 'ar' => 'مسؤول عن خدمات النظافة'],
        ],
        'SEC' => [
            'name' => ['en' => 'Security', 'ar' => 'الأمن'],
            'description' => ['en' => 'Security and safety management', 'ar' => 'إدارة الأمن والسلامة'],
        ],
        'IT' => [
            'name' => ['en' => 'IT Support', 'ar' => 'الدعم الفني'],
            'description' => ['en' => 'Information technology support and infrastructure', 'ar' => 'دعم تكنولوجيا المعلومات والبنية التحتية'],
        ],
        'FM' => [
            'name' => ['en' => 'Facilities Management', 'ar' => 'إدارة المرافق'],
            'description' => ['en' => 'General facilities and building management', 'ar' => 'إدارة المرافق والمباني العامة'],
        ],
    ];

    /**
     * Run the database seeds. A department belongs to one company (D2), so each company gets its own.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $companies = Company::all();
        if ($companies->isEmpty()) {
            $this->command?->warn('No companies found. Please run CompanySeeder first.');

            return;
        }

        foreach ($companies as $company) {
            MaintenanceDepartment::id((int) $company->id);

            foreach (self::DEPARTMENTS as $code => $department) {
                Department::firstOrCreate(
                    ['company_id' => $company->id, 'code' => $code],
                    [...$department, 'service_class' => ServiceClassEnum::SOFT, 'active' => true],
                );
            }

            $this->command?->info("Departments ready for {$company->name}: Maintenance, House Keeping, Security, IT Support, Facilities Management.");
        }
    }
}
