<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->foreignId('ppm_plan_id')->nullable()->after('id')->constrained('ppm_plans')->nullOnDelete();
            $table->date('ppm_due_date')->nullable()->after('ppm_plan_id');
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->index('ppm_plan_id');
            $table->unique(['ppm_plan_id', 'ppm_due_date'], 'uq_work_orders_ppm_cycle');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $hasUqWorkOrdersPpmCycle = (int) (DB::selectOne(
            "SELECT COUNT(*) AS cnt
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'work_orders'
               AND INDEX_NAME = 'uq_work_orders_ppm_cycle'"
        )->cnt ?? 0);

        $hasWorkOrdersPpmPlanIdIndex = (int) (DB::selectOne(
            "SELECT COUNT(*) AS cnt
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'work_orders'
               AND INDEX_NAME = 'work_orders_ppm_plan_id_index'"
        )->cnt ?? 0);

        // MySQL requires dropping FK constraints before dropping the supporting index.
        Schema::table('work_orders', function (Blueprint $table) use ($hasUqWorkOrdersPpmCycle, $hasWorkOrdersPpmPlanIdIndex) {
            $table->dropForeign(['ppm_plan_id']);

            // These may not exist during repeated rollbacks / partially applied states.
            // Drop them only if they exist to prevent MySQL error 1091.
            if ($hasUqWorkOrdersPpmCycle > 0) {
                $table->dropUnique('uq_work_orders_ppm_cycle');
            }
            if ($hasWorkOrdersPpmPlanIdIndex > 0) {
                $table->dropIndex(['ppm_plan_id']);
            }
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn(['ppm_plan_id', 'ppm_due_date']);
        });
    }
};
