<?php

use App\Enums\MediaTypeEnum;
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
        Schema::table('asset_media', function (Blueprint $table) {
            DB::statement('ALTER TABLE asset_media MODIFY COLUMN media_type TINYINT NULL');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // If `media_type` already contains NULLs, making the column NOT NULL will fail.
        // Convert NULLs to a valid default (IMAGE) before changing the column definition.
        DB::table('asset_media')
            ->whereNull('media_type')
            ->update(['media_type' => MediaTypeEnum::IMAGE]);

        Schema::table('asset_media', function (Blueprint $table) {
            DB::statement('ALTER TABLE asset_media MODIFY COLUMN media_type TINYINT NOT NULL');
        });
    }
};
