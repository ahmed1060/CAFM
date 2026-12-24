<?php

namespace Database\Seeders;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Models\Asset;
use App\Models\Checklist;
use App\Models\PpmPlan;

class SeedPpmPlan2ForTestingSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     *
     * This seeder prepares PPM plan ID = 2 with assets 1, 2, 3
     * for testing the generate-work-orders command.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        // Ensure assets 1, 2, 3 exist
        $assets = Asset::whereIn('id', [1, 2, 3])->get();

        if ($assets->count() < 3) {
            $this->command->warn('Assets 1, 2, 3 not found. Please run AssetSeeder first.');

            return;
        }

        // Get site_id from first asset
        $siteId = $assets->first()->site_id;

        // Get or create PPM plan with ID = 2
        $plan = PpmPlan::find(2);

        if (! $plan) {
            // Create plan with ID = 2
            $plan = PpmPlan::create([
                'id' => 2,
                'plan_number' => 'PPM-2026-TEST-002',
                'name' => [
                    'en' => 'Test PPM Plan for Work Order Generation',
                    'ar' => 'خطة PPM تجريبية لإنشاء أوامر العمل',
                ],
                'frequency' => FrequencyEnum::DAILY,
                'status' => PpmPlanStatusEnum::ACTIVE,
                'next_due' => now()->toDateString(), // Due today for testing
                'last_completed' => null,
                'site_id' => $siteId,
            ]);
            $this->command->info("Created PPM plan with ID = 2");
        } else {
            // Update existing plan to be ready for testing
            $plan->update([
                'status' => PpmPlanStatusEnum::ACTIVE,
                'next_due' => now()->toDateString(), // Due today for testing
                'site_id' => $siteId, // Ensure site_id is set
            ]);
            $this->command->info("Updated existing PPM plan ID = 2");
        }

        // Ensure plan is linked to assets 1, 2, 3
        $assetIds = [1, 2, 3];
        $currentAssets = $plan->assets()->get();
        $currentAssetIds = $currentAssets->pluck('id')->toArray();

        // Attach assets that are not already linked
        $assetsToAttach = array_diff($assetIds, $currentAssetIds);

        if (! empty($assetsToAttach)) {
            $plan->assets()->attach($assetsToAttach);
            $this->command->info("Linked assets " . implode(', ', $assetsToAttach) . " to PPM plan ID = 2");
        } else {
            $this->command->info("PPM plan ID = 2 is already linked to assets 1, 2, 3");
        }

        // Without a checklist the generated work orders have no tasks to do.
        if (! $plan->checklists()->exists()) {
            $checklist = Checklist::query()->where('site_id', $siteId)->whereHas('maintenanceTasks')->first();
            if ($checklist) {
                $plan->checklists()->attach($checklist->id);
                $this->command->info("Linked checklist {$checklist->id} to PPM plan ID = 2");
            } else {
                $this->command->warn('No checklist with tasks found for this site. Please run ChecklistSeeder and MaintenanceTaskSeeder first.');
            }
        }

        // Display summary - reload plan to get fresh relationships
        $plan->refresh();
        $linkedAssets = $plan->assets->pluck('id')->toArray();
        $this->command->info("PPM plan ID = 2 is now ready:");
        $this->command->info("  - Plan Number: {$plan->plan_number}");
        $this->command->info("  - Status: {$plan->status}");
        $this->command->info("  - Next Due: {$plan->next_due}");
        $this->command->info("  - Linked Assets: " . implode(', ', $linkedAssets));
        $this->command->info("");
        $this->command->info("You can now run: php artisan ppm:generate-work-orders");
        $this->command->info("This should create 3 work orders (one for each asset).");
    }
}
