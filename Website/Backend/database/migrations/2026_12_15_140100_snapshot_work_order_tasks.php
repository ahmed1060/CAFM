<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P1-28 (DB-07): copy each task's name, description, required flag, order and group onto the
 * work order's task row, so later checklist edits don't rewrite work-order history.
 * Existing rows are filled from the tasks as they are now, deleted tasks included.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('work_order_maintenance_tasks', function (Blueprint $table) {
            $table->json('task_name')->nullable()->after('maintenance_task_id');
            $table->text('task_description')->nullable()->after('task_name');
            $table->boolean('task_required')->nullable()->after('task_description');
            $table->integer('task_order')->nullable()->after('task_required');
            $table->json('task_group_name')->nullable()->after('task_order');
            $table->integer('task_group_order')->nullable()->after('task_group_name');
        });

        DB::statement(<<<'SQL'
            UPDATE work_order_maintenance_tasks wmt
            JOIN maintenance_tasks mt ON mt.id = wmt.maintenance_task_id
            LEFT JOIN checklist_task_groups g ON g.id = mt.task_group_id
            SET wmt.task_name = mt.name,
                wmt.task_description = mt.description,
                wmt.task_required = mt.required,
                wmt.task_order = mt.`order`,
                wmt.task_group_name = g.name,
                wmt.task_group_order = g.`order`
            WHERE wmt.task_name IS NULL
        SQL);
    }

    public function down(): void
    {
        Schema::table('work_order_maintenance_tasks', function (Blueprint $table) {
            $table->dropColumn(['task_name', 'task_description', 'task_required', 'task_order', 'task_group_name', 'task_group_order']);
        });
    }
};
