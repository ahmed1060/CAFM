<?php

namespace Database\Seeders;

use App\Models\WorkPermit;
use App\Models\WorkPermitTask;

class WorkPermitTaskSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $workPermits = WorkPermit::all();

        if ($workPermits->isEmpty()) {
            $this->command->warn('No work permits found. Please run WorkPermitSeeder first.');

            return;
        }

        foreach ($workPermits as $workPermit) {
            // Create tasks based on work permit category
            $tasks = $this->getTasksForCategory($workPermit->category);

            foreach ($tasks as $index => $task) {
                WorkPermitTask::create([
                    'work_permit_id' => $workPermit->id,
                    'name' => $task['name'],
                    'description' => $task['description'] ?? null,
                    'required' => $task['required'] ?? true,
                    'order' => $index + 1,
                ]);
            }
        }

        $this->command->info('Work permit tasks created successfully!');
    }

    /**
     * Get tasks based on work permit category.
     */
    private function getTasksForCategory(string $category): array
    {
        $categoryTasks = [
            \App\Enums\SafetyCategoryEnum::PRE_WORK => [
                [
                    'name' => [
                        'en' => 'Verify work area is clear of hazards',
                        'ar' => 'التحقق من أن منطقة العمل خالية من المخاطر',
                    ],
                    'description' => 'Check for obstacles, debris, and potential hazards in the work area.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Check access routes are clear',
                        'ar' => 'التحقق من أن طرق الوصول واضحة',
                    ],
                    'description' => 'Ensure emergency exits and access routes are unobstructed.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Verify safety equipment is available',
                        'ar' => 'التحقق من توفر معدات السلامة',
                    ],
                    'description' => 'Check that required safety equipment is present and functional.',
                    'required' => true,
                ],
            ],
            \App\Enums\SafetyCategoryEnum::ACTIVE_WORK => [
                [
                    'name' => [
                        'en' => 'Wear appropriate PPE',
                        'ar' => 'ارتداء معدات الحماية الشخصية المناسبة',
                    ],
                    'description' => 'Ensure all workers are wearing required personal protective equipment.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Monitor work area continuously',
                        'ar' => 'مراقبة منطقة العمل بشكل مستمر',
                    ],
                    'description' => 'Watch for changes in conditions or new hazards.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Follow safe work procedures',
                        'ar' => 'اتباع إجراءات العمل الآمنة',
                    ],
                    'description' => 'Adhere to established safe work practices.',
                    'required' => true,
                ],
            ],
            \App\Enums\SafetyCategoryEnum::POST_WORK => [
                [
                    'name' => [
                        'en' => 'Clean work area',
                        'ar' => 'تنظيف منطقة العمل',
                    ],
                    'description' => 'Remove all debris, tools, and materials from work area.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Store tools properly',
                        'ar' => 'تخزين الأدوات بشكل صحيح',
                    ],
                    'description' => 'Return all tools to designated storage locations.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Dispose of waste materials',
                        'ar' => 'التخلص من المواد المستهلكة',
                    ],
                    'description' => 'Properly dispose of all waste materials according to regulations.',
                    'required' => true,
                ],
            ],
            \App\Enums\SafetyCategoryEnum::EQUIPMENT_TOOLS => [
                [
                    'name' => [
                        'en' => 'Inspect tools for damage',
                        'ar' => 'فحص الأدوات للتأكد من عدم وجود تلف',
                    ],
                    'description' => 'Check all tools for visible damage or defects.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Verify calibration status',
                        'ar' => 'التحقق من حالة المعايرة',
                    ],
                    'description' => 'Ensure measuring tools are properly calibrated.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Test equipment functionality',
                        'ar' => 'اختبار وظائف المعدات',
                    ],
                    'description' => 'Test equipment to ensure it functions correctly.',
                    'required' => true,
                ],
            ],
            \App\Enums\SafetyCategoryEnum::SAFETY_ISOLATION => [
                [
                    'name' => [
                        'en' => 'Verify energy sources are isolated',
                        'ar' => 'التحقق من عزل مصادر الطاقة',
                    ],
                    'description' => 'Confirm all energy sources are properly isolated and locked out.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Check lockout/tagout devices',
                        'ar' => 'فحص أجهزة القفل والعلامات',
                    ],
                    'description' => 'Verify lockout/tagout devices are properly installed.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Verify barriers are in place',
                        'ar' => 'التحقق من وجود الحواجز',
                    ],
                    'description' => 'Ensure safety barriers and warning signs are properly positioned.',
                    'required' => true,
                ],
            ],
            \App\Enums\SafetyCategoryEnum::EMERGENCY => [
                [
                    'name' => [
                        'en' => 'Review emergency procedures',
                        'ar' => 'مراجعة إجراءات الطوارئ',
                    ],
                    'description' => 'Ensure all team members understand emergency procedures.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Identify evacuation routes',
                        'ar' => 'تحديد طرق الإخلاء',
                    ],
                    'description' => 'Confirm all workers know the evacuation routes.',
                    'required' => true,
                ],
                [
                    'name' => [
                        'en' => 'Verify first aid kit location',
                        'ar' => 'التحقق من موقع صندوق الإسعافات الأولية',
                    ],
                    'description' => 'Ensure first aid kit is accessible and fully stocked.',
                    'required' => true,
                ],
            ],
        ];

        // Return tasks for the specific category, or default tasks if category not found
        return $categoryTasks[$category] ?? [
            [
                'name' => [
                    'en' => 'Complete work permit checklist',
                    'ar' => 'إكمال قائمة التحقق من تصريح العمل',
                ],
                'description' => 'Follow all required steps for this work permit.',
                'required' => true,
            ],
        ];
    }
}
