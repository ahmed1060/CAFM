<?php

namespace Database\Seeders;

use App\Models\Department;

class DepartmentSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $maintenance = Department::create([
            'name' => [
                'en' => 'Maintenance',
                'ar' => 'الصيانة',
            ],
            'description' => [
                'en' => 'Handles all maintenance operations and repairs',
                'ar' => 'يتولى جميع عمليات الصيانة والإصلاح',
            ],
            'active' => true,
        ]);

        $cleaning = Department::create([
            'name' => [
                'en' => 'Cleaning',
                'ar' => 'النظافة',
            ],
            'description' => [
                'en' => 'Responsible for cleaning and sanitation services',
                'ar' => 'مسؤول عن خدمات التنظيف والصرف الصحي',
            ],
            'active' => true,
        ]);

        $security = Department::create([
            'name' => [
                'en' => 'Security',
                'ar' => 'الأمن',
            ],
            'description' => [
                'en' => 'Security and safety management',
                'ar' => 'إدارة الأمن والسلامة',
            ],
            'active' => true,
        ]);

        $it = Department::create([
            'name' => [
                'en' => 'IT Support',
                'ar' => 'الدعم الفني',
            ],
            'description' => [
                'en' => 'Information technology support and infrastructure',
                'ar' => 'دعم تكنولوجيا المعلومات والبنية التحتية',
            ],
            'active' => true,
        ]);

        $facilities = Department::create([
            'name' => [
                'en' => 'Facilities Management',
                'ar' => 'إدارة المرافق',
            ],
            'description' => [
                'en' => 'General facilities and building management',
                'ar' => 'إدارة المرافق والمباني العامة',
            ],
            'active' => true,
        ]);

        $this->command->info('Sample departments created successfully!');
        $this->command->info('');
        $this->command->info('=== Created Departments ===');
        $this->command->info('1. Maintenance (الصيانة)');
        $this->command->info('2. Cleaning (النظافة)');
        $this->command->info('3. Security (الأمن)');
        $this->command->info('4. IT Support (الدعم الفني)');
        $this->command->info('5. Facilities Management (إدارة المرافق)');
        $this->command->info('');
    }
}
