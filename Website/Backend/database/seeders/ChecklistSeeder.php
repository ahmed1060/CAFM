<?php

namespace Database\Seeders;

use App\Enums\FrequencyEnum;
use App\Models\AssetCategory;
use App\Models\Checklist;
use App\Models\PpmPlan;

class ChecklistSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     *
     * Always creates sample rows in ppm_checklists. If PpmPlan rows exist (after PpmPlanSeeder),
     * each checklist is linked to every plan with a matching frequency via ppm_plan_checklist.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $plans = PpmPlan::query()->get();

        $hvacCategory = $this->firstCategoryMatching(['HVAC', 'Cooling', 'Mechanical']);
        $pumpCategory = $this->firstCategoryMatching(['Pump']);
        $elevatorCategory = $this->firstCategoryMatching(['Elevator']);
        $fireCategory = $this->firstCategoryMatching(['Fire', 'Extinguisher']);

        $definitions = [
            [
                'name' => [
                    'en' => 'HVAC Monthly Inspection',
                    'ar' => 'فحص التكييف الشهري',
                ],
                'category_id' => $hvacCategory?->id,
                'frequency' => FrequencyEnum::MONTHLY,
                'duration' => '45 minutes',
                'safety_notes' => 'Ensure unit is powered off before inspection. Wear safety gloves when handling filters.',
                'description' => 'Routine monthly inspection of HVAC equipment: filters, coils, electrical connections, and operating parameters.',
                'required_tools' => ['Multimeter', 'Filter gauge', 'Screwdriver set', 'PPE gloves'],
            ],
            [
                'name' => [
                    'en' => 'Generator Weekly Check',
                    'ar' => 'فحص المولد الأسبوعي',
                ],
                'category_id' => $pumpCategory?->id,
                'frequency' => FrequencyEnum::WEEKLY,
                'duration' => '30 minutes',
                'safety_notes' => 'Check for leaks and unusual noises. Ensure proper ventilation.',
                'description' => 'Weekly walkthrough and basic checks for standby generator / pump systems.',
                'required_tools' => ['Flashlight', 'Ear protection', 'Inspection checklist'],
            ],
            [
                'name' => [
                    'en' => 'Fire Pump Quarterly Maintenance',
                    'ar' => 'صيانة مضخة الحريق الربع سنوية',
                ],
                'category_id' => $fireCategory?->id ?? $elevatorCategory?->id,
                'frequency' => FrequencyEnum::QUARTERLY,
                'duration' => '90 minutes',
                'safety_notes' => 'Isolate power before electrical checks. Follow site lockout/tagout procedures.',
                'description' => 'Quarterly service for fire pump and related controls; align with local fire code requirements.',
                'required_tools' => ['Pressure gauge', 'LOTO kit', 'Wrenches', 'Notebook for readings'],
            ],
            [
                'name' => [
                    'en' => 'Daily Equipment Check',
                    'ar' => 'فحص المعدات اليومي',
                ],
                'category_id' => $pumpCategory?->id,
                'frequency' => FrequencyEnum::DAILY,
                'duration' => '15 minutes',
                'safety_notes' => 'Keep clear of moving parts.',
                'description' => 'Daily walkthrough of the equipment: sound, leaks and readings.',
                'required_tools' => ['Flashlight', 'Inspection checklist'],
            ],
            [
                'name' => [
                    'en' => 'Annual Fire Safety Inspection',
                    'ar' => 'فحص السلامة من الحرائق السنوي',
                ],
                'category_id' => $fireCategory?->id,
                'frequency' => FrequencyEnum::YEARLY,
                'duration' => '2 hours',
                'safety_notes' => 'Tell the site before testing any alarm.',
                'description' => 'Yearly inspection of the fire safety equipment.',
                'required_tools' => ['Pressure gauge', 'Inspection checklist'],
            ],
        ];

        foreach ($definitions as $row) {
            $checklist = $this->ensureChecklist($row);
            $this->command->info("Checklist ready: {$checklist->getTranslation('name', 'en')} (id {$checklist->id})");

            foreach ($plans->where('frequency', $row['frequency']) as $plan) {
                $plan->checklists()->syncWithoutDetaching([$checklist->id]);
            }
        }

        if ($plans->isEmpty()) {
            $this->command->warn('No PPM plans found; checklists were created but not attached to any plan. Run PpmPlanSeeder when assets/plans exist, then re-run this seeder or attach manually.');
        }

        $this->command->info('Sample PPM checklists seeded successfully.');
    }

    /**
     * @param  array{name: array{en: string, ar: string}, category_id: int|null, frequency: int, duration: string, safety_notes: string, description: string, required_tools: array<int, string>}  $row
     */
    private function ensureChecklist(array $row): Checklist
    {
        $nameEn = $row['name']['en'];

        $checklist = Checklist::query()->where('name->en', $nameEn)->first();

        $payload = [
            'category_id' => $row['category_id'],
            'name' => $row['name'],
            'frequency' => $row['frequency'],
            'duration' => $row['duration'],
            'safety_notes' => $row['safety_notes'],
            'description' => $row['description'],
            'required_tools' => $row['required_tools'],
        ];

        $plan = PpmPlan::query()->where('frequency', $row['frequency'])->first();
        if ($plan?->site_id) {
            $payload['site_id'] = $plan->site_id;
        }

        if ($checklist) {
            $checklist->update($payload);

            return $checklist->fresh();
        }

        return Checklist::query()->create($payload);
    }

    /**
     * @param  list<string>  $keywords
     */
    private function firstCategoryMatching(array $keywords): ?AssetCategory
    {
        foreach ($keywords as $keyword) {
            $category = AssetCategory::query()
                ->where('name->en', 'like', '%'.$keyword.'%')
                ->first();

            if ($category) {
                return $category;
            }
        }

        return null;
    }
}
