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
        Schema::table('work_permits', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('id')->constrained('sites')->nullOnDelete();
            $table->index('site_id');
        });

        $this->backfillSiteIdFromAssets();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_permits', function (Blueprint $table) {
            $table->dropForeign(['site_id']);
            $table->dropIndex(['site_id']);
            $table->dropColumn('site_id');
        });
    }

    /**
     * Prefer the site of the first linked asset when present.
     */
    private function backfillSiteIdFromAssets(): void
    {
        $rows = DB::table('asset_work_permit')
            ->join('assets', 'assets.id', '=', 'asset_work_permit.asset_id')
            ->whereNotNull('assets.site_id')
            ->orderBy('asset_work_permit.id')
            ->get(['asset_work_permit.work_permit_id', 'assets.site_id']);

        $byPermit = [];
        foreach ($rows as $row) {
            $permitId = (int) $row->work_permit_id;
            if (! array_key_exists($permitId, $byPermit)) {
                $byPermit[$permitId] = (int) $row->site_id;
            }
        }

        foreach ($byPermit as $permitId => $siteId) {
            DB::table('work_permits')
                ->where('id', $permitId)
                ->whereNull('site_id')
                ->update(['site_id' => $siteId]);
        }
    }
};
