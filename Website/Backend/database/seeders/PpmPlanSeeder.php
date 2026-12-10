<?php

namespace Database\Seeders;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Models\Asset;
use App\Models\PpmPlan;

class PpmPlanSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $assets = Asset::all();

        if ($assets->isEmpty()) {
            $this->command->warn('No assets found. Please run AssetSeeder first.');

            return;
        }

        // Get first asset to extract site_id
        $firstAsset = $assets->first();
        $siteId = $firstAsset->site_id;

        // Get first 3 assets for linking
        $assetIds = $assets->take(3)->pluck('id')->toArray();

        // Plan due TODAY – for testing: php artisan ppm:generate-work-orders
        $dueTodayPlan = PpmPlan::firstOrCreate(
            ['plan_number' => 'PPM-2026-000'],
            [
                'name' => [
                    'en' => 'Daily PPM Due Today (Test)',
                    'ar' => 'خطة PPM يومية مستحقة اليوم (اختبار)',
                ],
                'frequency' => FrequencyEnum::DAILY,
                'status' => PpmPlanStatusEnum::ACTIVE,
                'next_due' => now()->toDateString(),
                'last_completed' => null,
                'site_id' => $siteId,
            ]
        );
        $dueTodayPlan->update(['next_due' => now()->toDateString(), 'status' => PpmPlanStatusEnum::ACTIVE]);
        if (! empty($assetIds) && $dueTodayPlan->assets()->count() === 0) {
            $dueTodayPlan->assets()->attach([$assetIds[0]]);
        }

        // Monthly HVAC Maintenance Plan
        $monthlyPlan = PpmPlan::create([
            'plan_number' => 'PPM-2026-001',
            'name' => [
                'en' => 'Monthly HVAC Maintenance Plan',
                'ar' => 'خطة صيانة التكييف الشهرية',
            ],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'next_due' => now()->addMonth()->toDateString(),
            'last_completed' => now()->subMonth()->toDateString(),
            'site_id' => $siteId,
        ]);

        // Link assets to monthly plan
        if (! empty($assetIds)) {
            $monthlyPlan->assets()->attach($assetIds);
        }

        // Weekly Pump Inspection Plan
        $weeklyPlan = PpmPlan::create([
            'plan_number' => 'PPM-2026-002',
            'name' => [
                'en' => 'Weekly Pump Inspection Plan',
                'ar' => 'خطة فحص المضخات الأسبوعية',
            ],
            'frequency' => FrequencyEnum::WEEKLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'next_due' => now()->addWeek()->toDateString(),
            'last_completed' => now()->subWeek()->toDateString(),
            'site_id' => $siteId,
        ]);

        // Link first asset (pump) to weekly plan
        if (! empty($assetIds)) {
            $weeklyPlan->assets()->attach([$assetIds[0]]);
        }

        // Quarterly Elevator Service Plan
        $quarterlyPlan = PpmPlan::create([
            'plan_number' => 'PPM-2026-003',
            'name' => [
                'en' => 'Quarterly Elevator Service Plan',
                'ar' => 'خطة خدمة المصاعد الربع سنوية',
            ],
            'frequency' => FrequencyEnum::QUARTERLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'next_due' => now()->addMonths(3)->toDateString(),
            'last_completed' => now()->subMonths(3)->toDateString(),
            'site_id' => $siteId,
        ]);

        // Link second asset (elevator) to quarterly plan
        if (count($assetIds) >= 2) {
            $quarterlyPlan->assets()->attach([$assetIds[1]]);
        }

        // Draft Plan (not yet active)
        $draftPlan = PpmPlan::create([
            'plan_number' => 'PPM-2026-004',
            'name' => [
                'en' => 'Annual Fire Safety Inspection',
                'ar' => 'فحص السلامة من الحرائق السنوي',
            ],
            'frequency' => FrequencyEnum::YEARLY,
            'status' => PpmPlanStatusEnum::DRAFT,
            'next_due' => null,
            'last_completed' => null,
            'site_id' => $siteId,
        ]);

        // Link third asset (fire extinguisher) to draft plan
        if (count($assetIds) >= 3) {
            $draftPlan->assets()->attach([$assetIds[2]]);
        }

        // Paused Plan
        $pausedPlan = PpmPlan::create([
            'plan_number' => 'PPM-2026-005',
            'name' => [
                'en' => 'Daily Equipment Check',
                'ar' => 'فحص المعدات اليومي',
            ],
            'frequency' => FrequencyEnum::DAILY,
            'status' => PpmPlanStatusEnum::PAUSED,
            'next_due' => now()->addDay()->toDateString(),
            'last_completed' => now()->subDay()->toDateString(),
            'site_id' => $siteId,
        ]);

        // Completed Plan
        $completedPlan = PpmPlan::create([
            'plan_number' => 'PPM-2025-001',
            'name' => [
                'en' => 'Completed Annual Maintenance',
                'ar' => 'الصيانة السنوية المكتملة',
            ],
            'frequency' => FrequencyEnum::YEARLY,
            'status' => PpmPlanStatusEnum::COMPLETED,
            'next_due' => null,
            'last_completed' => now()->subYear()->toDateString(),
            'site_id' => $siteId,
        ]);

        $this->command->info('Sample PPM plans created successfully!');
    }
}
