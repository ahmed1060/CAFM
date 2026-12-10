<?php

namespace Database\Seeders;

use App\Models\WorkOrder;

class CleanWorkOrdersForPlan2Seeder extends DemoSeeder
{
    /**
     * Delete all work orders for PPM plan ID = 2 for testing purposes.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $workOrders = WorkOrder::where('ppm_plan_id', 2)->get();
        $this->command->info("Found " . $workOrders->count() . " work orders for PPM plan ID = 2:");
        foreach ($workOrders as $wo) {
            $this->command->info("  - WO ID: {$wo->id}, Asset ID: {$wo->asset_id}, Due Date: {$wo->ppm_due_date}");
        }

        $deleted = WorkOrder::where('ppm_plan_id', 2)->delete();
        $this->command->info("Deleted {$deleted} work orders for PPM plan ID = 2");
    }
}
