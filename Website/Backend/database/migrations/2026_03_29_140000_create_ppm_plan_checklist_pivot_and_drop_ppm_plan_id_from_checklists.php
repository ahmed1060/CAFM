<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // 1) Create pivot table
        if (! Schema::hasTable('ppm_plan_checklist')) {
            Schema::create('ppm_plan_checklist', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ppm_plan_id')->constrained('ppm_plans')->cascadeOnDelete();
                $table->foreignId('checklist_id')->constrained('ppm_checklists')->cascadeOnDelete();
                $table->unique(['ppm_plan_id', 'checklist_id'], 'ppm_plan_checklist_unique');
            });
        }

        // 2) Migrate existing ppm_checklists.ppm_plan_id data into pivot
        if (Schema::hasColumn('ppm_checklists', 'ppm_plan_id')) {
            DB::table('ppm_checklists')
                ->whereNotNull('ppm_plan_id')
                ->orderBy('id')
                ->chunkById(100, function ($rows) {
                    $insert = [];
                    foreach ($rows as $row) {
                        $insert[] = [
                            'ppm_plan_id' => $row->ppm_plan_id,
                            'checklist_id' => $row->id,
                        ];
                    }

                    if (! empty($insert)) {
                        // Use insertOrIgnore to avoid duplicate rows if migration is retried.
                        DB::table('ppm_plan_checklist')->insertOrIgnore($insert);
                    }
                });
        }

        // 3) Drop foreign key + column from ppm_checklists
        if (Schema::hasColumn('ppm_checklists', 'ppm_plan_id')) {
            Schema::table('ppm_checklists', function (Blueprint $table) {
                $table->dropForeign(['ppm_plan_id']);
                $table->dropColumn('ppm_plan_id');
            });
        }
    }

    public function down(): void
    {
        // 1) Re-add ppm_plan_id to ppm_checklists (nullable, since some templates may not belong to a single plan)
        if (! Schema::hasColumn('ppm_checklists', 'ppm_plan_id')) {
            Schema::table('ppm_checklists', function (Blueprint $table) {
                $table->foreignId('ppm_plan_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('ppm_plans')
                    ->cascadeOnDelete();
            });
        }

        // 2) Best-effort restore: for each checklist that has at least one pivot row,
        //    set ppm_plan_id to the FIRST associated ppm_plan_id (if not already set).
        if (Schema::hasTable('ppm_plan_checklist')) {
            $rows = DB::table('ppm_plan_checklist')
                ->select('checklist_id', DB::raw('MIN(ppm_plan_id) as ppm_plan_id'))
                ->groupBy('checklist_id')
                ->get();

            foreach ($rows as $row) {
                DB::table('ppm_checklists')
                    ->where('id', $row->checklist_id)
                    ->whereNull('ppm_plan_id')
                    ->update(['ppm_plan_id' => $row->ppm_plan_id]);
            }
        }

        // 3) Drop pivot table
        if (Schema::hasTable('ppm_plan_checklist')) {
            Schema::dropIfExists('ppm_plan_checklist');
        }
    }
};

