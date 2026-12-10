<?php

namespace Database\Seeders;

use App\Models\WorkOrder;

class DebugWorkOrdersSeeder extends DemoSeeder
{
    /**
     * Debug: Show all work orders for PPM plan ID = 2.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $workOrders = WorkOrder::where('ppm_plan_id', 2)->get();
        $this->command->info("Total work orders for PPM plan ID = 2: " . $workOrders->count());

        foreach ($workOrders as $wo) {
            $this->command->info("  - WO ID: {$wo->id}, Asset ID: {$wo->asset_id}, Due Date: {$wo->ppm_due_date}, Created: {$wo->created_at}");
        }

        // Check for assets 2 and 3 specifically
        $wo2 = WorkOrder::where('ppm_plan_id', 2)->where('asset_id', 2)->get();
        $wo3 = WorkOrder::where('ppm_plan_id', 2)->where('asset_id', 3)->get();

        $this->command->info("Work orders for asset 2: " . $wo2->count());
        foreach ($wo2 as $wo) {
            $this->command->info("  - WO ID: {$wo->id}, Due Date: {$wo->ppm_due_date}");
        }

        $this->command->info("Work orders for asset 3: " . $wo3->count());
        foreach ($wo3 as $wo) {
            $this->command->info("  - WO ID: {$wo->id}, Due Date: {$wo->ppm_due_date}");
        }
    }
}
