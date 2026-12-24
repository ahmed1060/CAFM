<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * CLS-07: the permit itself says what kind of work it covers (Hot Work, Confined Space Entry…).
     * Until now only its tasks could, and only through the Excel import.
     *
     * A permit already saved takes the type of its tasks when all those that have one agree.
     * Otherwise it stays empty until someone picks it. The tasks keep theirs.
     */
    public function up(): void
    {
        Schema::table('work_permits', function (Blueprint $table) {
            $table->unsignedTinyInteger('work_type')->nullable()->after('category');
        });

        $this->fillFromTasks();
    }

    /**
     * On its own so a test can run it on saved rows without changing the table.
     */
    public function fillFromTasks(): void
    {
        DB::table('work_permit_tasks')
            ->whereNull('deleted_at')
            ->whereNotNull('work_type')
            ->groupBy('work_permit_id')
            ->havingRaw('COUNT(DISTINCT work_type) = 1')
            ->selectRaw('work_permit_id, MIN(work_type) as permit_type')
            ->get()
            ->groupBy('permit_type')
            ->each(function ($permits, $workType) {
                foreach ($permits->pluck('work_permit_id')->chunk(500) as $ids) {
                    DB::table('work_permits')->whereIn('id', $ids->all())->update(['work_type' => (int) $workType]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('work_permits', function (Blueprint $table) {
            $table->dropColumn('work_type');
        });
    }
};
