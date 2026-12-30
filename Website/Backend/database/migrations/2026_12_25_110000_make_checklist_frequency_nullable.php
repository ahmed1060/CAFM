<?php

use App\Enums\FrequencyEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * CLS-06: the PPM plan is the only place that says how often a checklist runs. The column stops
     * being filled, so it has to allow null. Values already saved stay in it and are no longer read.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE ppm_checklists MODIFY frequency TINYINT UNSIGNED NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE ppm_checklists ALTER COLUMN frequency DROP NOT NULL');
        } else {
            Schema::table('ppm_checklists', function (Blueprint $table) {
                $table->unsignedTinyInteger('frequency')->nullable()->change();
            });
        }
    }

    /**
     * Checklists saved since have no frequency: they take the most frequent one of their PPM plans,
     * or Monthly when no plan uses them.
     */
    public function down(): void
    {
        DB::table('ppm_checklists')
            ->whereNull('frequency')
            ->orderBy('id')
            ->select('id')
            ->chunkById(200, function ($checklists) {
                foreach ($checklists as $checklist) {
                    $frequency = DB::table('ppm_plan_checklist')
                        ->join('ppm_plans', 'ppm_plans.id', '=', 'ppm_plan_checklist.ppm_plan_id')
                        ->where('ppm_plan_checklist.checklist_id', $checklist->id)
                        ->min('ppm_plans.frequency');

                    DB::table('ppm_checklists')
                        ->where('id', $checklist->id)
                        ->update(['frequency' => $frequency ?? FrequencyEnum::MONTHLY]);
                }
            });

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE ppm_checklists MODIFY frequency TINYINT UNSIGNED NOT NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE ppm_checklists ALTER COLUMN frequency SET NOT NULL');
        } else {
            Schema::table('ppm_checklists', function (Blueprint $table) {
                $table->unsignedTinyInteger('frequency')->nullable(false)->change();
            });
        }
    }
};
