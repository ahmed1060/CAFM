<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop foreign key constraints first
        DB::statement('ALTER TABLE work_orders DROP FOREIGN KEY work_orders_building_id_foreign');
        DB::statement('ALTER TABLE work_orders DROP FOREIGN KEY work_orders_floor_id_foreign');

        // Make columns nullable using ALTER TABLE
        DB::statement('ALTER TABLE work_orders MODIFY building_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE work_orders MODIFY floor_id BIGINT UNSIGNED NULL');

        // Re-add foreign key constraints with nullOnDelete
        DB::statement('ALTER TABLE work_orders ADD CONSTRAINT work_orders_building_id_foreign FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE SET NULL');
        DB::statement('ALTER TABLE work_orders ADD CONSTRAINT work_orders_floor_id_foreign FOREIGN KEY (floor_id) REFERENCES floors(id) ON DELETE SET NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop foreign key constraints
        DB::statement('ALTER TABLE work_orders DROP FOREIGN KEY work_orders_building_id_foreign');
        DB::statement('ALTER TABLE work_orders DROP FOREIGN KEY work_orders_floor_id_foreign');

        // Make columns not nullable using ALTER TABLE
        DB::statement('ALTER TABLE work_orders MODIFY building_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE work_orders MODIFY floor_id BIGINT UNSIGNED NOT NULL');

        // Re-add foreign key constraints with cascadeOnDelete
        DB::statement('ALTER TABLE work_orders ADD CONSTRAINT work_orders_building_id_foreign FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE work_orders ADD CONSTRAINT work_orders_floor_id_foreign FOREIGN KEY (floor_id) REFERENCES floors(id) ON DELETE CASCADE');
    }
};
