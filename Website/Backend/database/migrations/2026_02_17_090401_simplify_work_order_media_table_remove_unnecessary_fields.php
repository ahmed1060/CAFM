<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop columns using ALTER TABLE
        DB::statement('ALTER TABLE work_order_media DROP COLUMN file_name');
        DB::statement('ALTER TABLE work_order_media DROP COLUMN media_type');
        DB::statement('ALTER TABLE work_order_media DROP COLUMN uploaded_at');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Re-add columns using ALTER TABLE
        DB::statement('ALTER TABLE work_order_media ADD COLUMN file_name VARCHAR(255) NOT NULL AFTER file_url');
        DB::statement('ALTER TABLE work_order_media ADD COLUMN media_type VARCHAR(255) NOT NULL AFTER file_name');
        DB::statement('ALTER TABLE work_order_media ADD COLUMN uploaded_at TIMESTAMP NULL AFTER uploaded_by');
    }
};
