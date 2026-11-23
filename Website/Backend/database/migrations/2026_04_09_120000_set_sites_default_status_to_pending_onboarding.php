<?php

use App\Enums\SiteStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement(
            'ALTER TABLE `sites` MODIFY `status` TINYINT UNSIGNED NOT NULL DEFAULT ' . SiteStatusEnum::PENDING_ONBOARDING
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement(
            'ALTER TABLE `sites` MODIFY `status` TINYINT UNSIGNED NOT NULL DEFAULT ' . SiteStatusEnum::ACTIVE
        );
    }
};

