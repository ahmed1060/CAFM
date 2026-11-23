<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('asset_media', function (Blueprint $table) {
            $table->string('file_name')->nullable()->change();
        });
    }

    public function down(): void
    {
        // If `file_name` already contains NULLs, making the column NOT NULL will fail.
        // Convert NULLs to an empty string before changing the column definition.
        \Illuminate\Support\Facades\DB::table('asset_media')
            ->whereNull('file_name')
            ->update(['file_name' => '']);

        Schema::table('asset_media', function (Blueprint $table) {
            $table->string('file_name')->nullable(false)->change();
        });
    }
};
