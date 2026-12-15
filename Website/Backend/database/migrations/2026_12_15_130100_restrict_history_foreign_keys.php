<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1-27 (DB-01): a real (hard) delete must never wipe work-order history.
 *
 * These foreign keys used ON DELETE CASCADE, so hard-deleting a site, company,
 * building, user or checklist task silently removed work orders, their status
 * history, assignments and checklist results. They now RESTRICT: the database
 * refuses the hard delete while history points at the row. Normal deletes in
 * the app are soft deletes and are not affected.
 */
return new class () extends Migration {
    /** @var list<array{0:string,1:string,2:string}> table, column, referenced table */
    private array $keys = [
        ['work_orders', 'site_id', 'sites'],
        ['work_orders', 'created_by', 'users'],
        ['work_order_status_history', 'changed_by', 'users'],
        ['work_order_assignments', 'assigned_to', 'users'],
        ['work_order_assignments', 'assigned_by', 'users'],
        ['work_order_maintenance_tasks', 'maintenance_task_id', 'maintenance_tasks'],
        ['assets', 'site_id', 'sites'],
        ['buildings', 'site_id', 'sites'],
        ['floors', 'building_id', 'buildings'],
        ['sites', 'company_id', 'companies'],
    ];

    public function up(): void
    {
        foreach ($this->keys as [$table, $column, $references]) {
            Schema::table($table, function (Blueprint $blueprint) use ($column, $references) {
                $blueprint->dropForeign([$column]);
                $blueprint->foreign($column)->references('id')->on($references)->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->keys as [$table, $column, $references]) {
            Schema::table($table, function (Blueprint $blueprint) use ($column, $references) {
                $blueprint->dropForeign([$column]);
                $blueprint->foreign($column)->references('id')->on($references)->cascadeOnDelete();
            });
        }
    }
};
