<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     *
     * Add site_id to ppm_checklists for the onboarding/import site.
     * Listing/display of checklists is unchanged; this only stores the site.
     */
    public function up(): void
    {
        Schema::table('ppm_checklists', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('id')->constrained('sites')->nullOnDelete();
            $table->index('site_id');
        });

        $this->backfillSiteIdFromAssets();
        $this->backfillSiteIdFromPpmPlans();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ppm_checklists', function (Blueprint $table) {
            $table->dropForeign(['site_id']);
            $table->dropIndex(['site_id']);
            $table->dropColumn('site_id');
        });
    }

    private function backfillSiteIdFromAssets(): void
    {
        DB::table('ppm_checklists')
            ->whereNull('ppm_checklists.site_id')
            ->whereNotNull('ppm_checklists.asset_id')
            ->join('assets', 'assets.id', '=', 'ppm_checklists.asset_id')
            ->whereNotNull('assets.site_id')
            ->update(['ppm_checklists.site_id' => DB::raw('assets.site_id')]);
    }

    private function backfillSiteIdFromPpmPlans(): void
    {
        $checklistIds = DB::table('ppm_checklists')
            ->whereNull('site_id')
            ->pluck('id');

        if ($checklistIds->isEmpty()) {
            return;
        }

        $planSiteIds = DB::table('ppm_plan_checklist')
            ->join('ppm_plans', 'ppm_plans.id', '=', 'ppm_plan_checklist.ppm_plan_id')
            ->whereIn('ppm_plan_checklist.checklist_id', $checklistIds)
            ->whereNotNull('ppm_plans.site_id')
            ->orderBy('ppm_plan_checklist.id')
            ->get(['ppm_plan_checklist.checklist_id', 'ppm_plans.site_id'])
            ->unique('checklist_id');

        foreach ($planSiteIds as $row) {
            DB::table('ppm_checklists')
                ->where('id', $row->checklist_id)
                ->whereNull('site_id')
                ->update(['site_id' => $row->site_id]);
        }
    }
};
