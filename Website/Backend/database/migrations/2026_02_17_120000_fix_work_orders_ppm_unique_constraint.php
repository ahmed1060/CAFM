<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     *
     * Fix the unique constraint on work_orders to include asset_id,
     * allowing multiple work orders for the same PPM plan and due date
     * but for different assets.
     */
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            // Drop the old unique constraint
            $table->dropUnique('uq_work_orders_ppm_cycle');
        });

        Schema::table('work_orders', function (Blueprint $table) {
            // Add new unique constraint that includes asset_id
            // This allows multiple work orders for the same plan and due date,
            // but ensures one work order per plan-asset-due_date combination
            $table->unique(['ppm_plan_id', 'asset_id', 'ppm_due_date'], 'uq_work_orders_ppm_asset_cycle');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            // Drop the new constraint
            $table->dropUnique('uq_work_orders_ppm_asset_cycle');
        });

        Schema::table('work_orders', function (Blueprint $table) {
            // Restore the old constraint
            $table->unique(['ppm_plan_id', 'ppm_due_date'], 'uq_work_orders_ppm_cycle');
        });
    }
};
