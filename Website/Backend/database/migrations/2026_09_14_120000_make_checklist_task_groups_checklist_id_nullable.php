<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Task groups are global (shared across checklists); checklist_id is optional/legacy.
     */
    public function up(): void
    {
        Schema::table('checklist_task_groups', function (Blueprint $table) {
            $table->dropForeign(['checklist_id']);
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE checklist_task_groups MODIFY checklist_id BIGINT UNSIGNED NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE checklist_task_groups ALTER COLUMN checklist_id DROP NOT NULL');
        } else {
            // sqlite / others: recreate is heavy; ignore if already nullable from create migration
            try {
                Schema::table('checklist_task_groups', function (Blueprint $table) {
                    $table->unsignedBigInteger('checklist_id')->nullable()->change();
                });
            } catch (\Throwable $e) {
                // Fresh installs already have nullable checklist_id from create migration.
            }
        }

        Schema::table('checklist_task_groups', function (Blueprint $table) {
            $table->foreign('checklist_id')
                ->references('id')
                ->on('ppm_checklists')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checklist_task_groups', function (Blueprint $table) {
            $table->dropForeign(['checklist_id']);
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE checklist_task_groups MODIFY checklist_id BIGINT UNSIGNED NOT NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE checklist_task_groups ALTER COLUMN checklist_id SET NOT NULL');
        }

        Schema::table('checklist_task_groups', function (Blueprint $table) {
            $table->foreign('checklist_id')
                ->references('id')
                ->on('ppm_checklists')
                ->cascadeOnDelete();
        });
    }
};
