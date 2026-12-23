<?php

use App\Enums\AssetDomainEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * V7 parts catalog (owner, Dec 23: "ah f3lan 5aleh y3mlha fe 5ana lwa7daaha"): the machine's
 * Asset ID gets its own field, apart from the maker's serial number. The parts file finds its
 * machines by it.
 *
 * Unique per site among assets that aren't deleted, the same way as serial numbers
 * (2026_12_15_140000): a generated column holds "site|code" only while the row is live.
 *
 * Industrial assets already loaded get their serial number as their Asset ID: on the V7 data
 * the two are the same for every machine. Facility assets stay empty.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('asset_code', 100)->nullable()->after('serial_number');
            $table->string('active_asset_code', 120)->nullable()
                ->storedAs("IF(`deleted_at` IS NULL AND `asset_code` IS NOT NULL, CONCAT(`site_id`, '|', `asset_code`), NULL)");
            $table->unique('active_asset_code');
        });

        $this->backfill();
    }

    /** Industrial assets with no Asset ID take their serial number. Safe to run again. */
    public function backfill(): int
    {
        return DB::table('assets')
            ->where('asset_domain', AssetDomainEnum::INDUSTRIAL)
            ->whereNull('asset_code')
            ->whereRaw('CHAR_LENGTH(serial_number) <= 100')
            ->update(['asset_code' => DB::raw('serial_number')]);
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropUnique(['active_asset_code']);
            $table->dropColumn(['active_asset_code', 'asset_code']);
        });
    }
};
