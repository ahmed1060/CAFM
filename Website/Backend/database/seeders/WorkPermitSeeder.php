<?php

namespace Database\Seeders;

use App\Enums\SafetyCategoryEnum;
use App\Enums\WorkPermitWorkTypeEnum;
use App\Models\Site;
use App\Models\WorkPermit;

class WorkPermitSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $siteId = Site::query()->value('id');

        $permits = [
            // Pre-Work Permits
            [
                'checklist_number' => 'SCL-001',
                'name' => 'Site Inspection Checklist',
                'description' => 'Complete site inspection before starting work. Check for hazards, access routes, and safety equipment availability.',
                'category' => SafetyCategoryEnum::PRE_WORK,
                'mandatory' => true,
            ],
            [
                'checklist_number' => 'SCL-002',
                'name' => 'Equipment Verification',
                'description' => 'Verify all required equipment is present, functional, and properly calibrated before work begins.',
                'category' => SafetyCategoryEnum::PRE_WORK,
                'mandatory' => true,
            ],
            [
                'checklist_number' => 'SCL-003',
                'name' => 'Safety Briefing Confirmation',
                'description' => 'Confirm all team members have received and understood the safety briefing.',
                'category' => SafetyCategoryEnum::PRE_WORK,
                'mandatory' => true,
            ],
            // Active Work Permits
            [
                'checklist_number' => 'SCL-004',
                'name' => 'Personal Protective Equipment Check',
                'description' => 'Ensure all workers are wearing appropriate PPE throughout the work activity.',
                'category' => SafetyCategoryEnum::ACTIVE_WORK,
                'mandatory' => true,
            ],
            [
                'checklist_number' => 'SCL-005',
                'name' => 'Work Area Monitoring',
                'description' => 'Continuous monitoring of work area for any changes in conditions or new hazards.',
                'category' => SafetyCategoryEnum::ACTIVE_WORK,
                'mandatory' => false,
            ],
            // Post-Work Permits
            [
                'checklist_number' => 'SCL-006',
                'name' => 'Work Area Cleanup',
                'description' => 'Ensure work area is cleaned, tools are stored, and all materials are properly disposed of.',
                'category' => SafetyCategoryEnum::POST_WORK,
                'mandatory' => true,
            ],
            [
                'checklist_number' => 'SCL-007',
                'name' => 'Equipment Return Verification',
                'description' => 'Verify all equipment has been returned to storage and is in proper condition.',
                'category' => SafetyCategoryEnum::POST_WORK,
                'mandatory' => true,
            ],
            // Equipment & Tools Permits
            [
                'checklist_number' => 'SCL-008',
                'name' => 'Tool Inspection',
                'description' => 'Inspect all tools for damage, proper calibration, and functionality before use.',
                'category' => SafetyCategoryEnum::EQUIPMENT_TOOLS,
                'mandatory' => true,
            ],
            // Safety & Isolation Permits
            [
                'checklist_number' => 'SCL-009',
                'name' => 'Lockout/Tagout Verification',
                'work_type' => WorkPermitWorkTypeEnum::ELECTRICAL_WORK,
                'description' => 'Verify all energy sources are properly isolated and locked out before work begins.',
                'category' => SafetyCategoryEnum::SAFETY_ISOLATION,
                'mandatory' => true,
            ],
            [
                'checklist_number' => 'SCL-010',
                'name' => 'Barrier and Signage Check',
                'description' => 'Ensure proper barriers and warning signs are in place to protect workers and public.',
                'category' => SafetyCategoryEnum::SAFETY_ISOLATION,
                'mandatory' => true,
            ],
            // Emergency Permits
            [
                'checklist_number' => 'SCL-011',
                'name' => 'Emergency Response Plan Review',
                'description' => 'Review emergency procedures, evacuation routes, and contact information before starting work.',
                'category' => SafetyCategoryEnum::EMERGENCY,
                'mandatory' => true,
            ],
            [
                'checklist_number' => 'SCL-012',
                'name' => 'First Aid Kit Availability',
                'description' => 'Verify first aid kit is accessible and fully stocked at the work location.',
                'category' => SafetyCategoryEnum::EMERGENCY,
                'mandatory' => true,
            ],
        ];

        foreach ($permits as $permit) {
            WorkPermit::create(array_merge(['work_type' => WorkPermitWorkTypeEnum::GENERAL_MAINTENANCE], $permit, [
                'site_id' => $siteId,
                'last_updated' => now(),
            ]));
        }

        $this->command->info('Sample work permits created successfully!');
    }
}
