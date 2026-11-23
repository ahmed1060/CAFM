<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('work_order_type')->default(2)->after('ppm_due_date');
        });

        // Backfill: existing PPM work orders (with ppm_plan_id) get work_order_type = PPM (1)
        DB::table('work_orders')->whereNotNull('ppm_plan_id')->update(['work_order_type' => 1]);
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn('work_order_type');
        });
    }
};
