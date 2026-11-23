<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE work_orders ADD COLUMN on_hold_started_at TIMESTAMP NULL AFTER on_hold_reason');
        DB::statement('ALTER TABLE work_orders ADD COLUMN sla_frozen_minutes INT UNSIGNED NULL DEFAULT 0 AFTER on_hold_started_at');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE work_orders DROP COLUMN sla_frozen_minutes');
        DB::statement('ALTER TABLE work_orders DROP COLUMN on_hold_started_at');
    }
};
