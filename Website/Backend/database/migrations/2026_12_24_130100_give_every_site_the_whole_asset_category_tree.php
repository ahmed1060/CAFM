<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * CC-27 (D19): every site starts with the whole asset category tree, so nothing changes for a
 * site until someone edits its list.
 */
return new class () extends Migration {
    public function up(): void
    {
        $now = now()->toDateTimeString();

        DB::table('asset_category_site')->insertUsing(
            ['asset_category_id', 'site_id', 'created_at', 'updated_at'],
            DB::table('asset_categories')
                ->crossJoin('sites')
                ->whereNull('asset_categories.deleted_at')
                ->whereNotExists(fn ($existing) => $existing
                    ->from('asset_category_site as existing_offer')
                    ->whereColumn('existing_offer.asset_category_id', 'asset_categories.id')
                    ->whereColumn('existing_offer.site_id', 'sites.id'))
                ->select('asset_categories.id', 'sites.id as site_id')
                ->selectRaw('? as created_at, ? as updated_at', [$now, $now])
        );
    }

    public function down(): void
    {
        // The rows go with the table in 2026_12_24_130000_create_asset_category_site_table.
    }
};
