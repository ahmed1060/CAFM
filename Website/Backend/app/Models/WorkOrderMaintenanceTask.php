<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A task on a work order.
 *
 * P1-28 (DB-07): when a task is put on a work order, its name, description, required flag,
 * order and group are copied here. Editing, renaming or removing the task in its checklist
 * later changes nothing on work orders that already have it.
 */
class WorkOrderMaintenanceTask extends Pivot
{
    protected $table = 'work_order_maintenance_tasks';

    public $incrementing = true;

    protected $casts = [
        'completed' => 'boolean',
        'task_name' => 'array',
        'task_required' => 'boolean',
        'task_order' => 'integer',
        'task_group_name' => 'array',
        'task_group_order' => 'integer',
    ];

    public const SNAPSHOT_COLUMNS = [
        'task_name',
        'task_description',
        'task_required',
        'task_order',
        'task_group_name',
        'task_group_order',
    ];

    protected static function booted(): void
    {
        static::creating(function (WorkOrderMaintenanceTask $row) {
            if ($row->task_name !== null) {
                return;
            }

            $task = MaintenanceTask::withTrashed()->find($row->maintenance_task_id);
            if ($task) {
                $row->fill(self::snapshotOf($task));
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public static function snapshotOf(MaintenanceTask $task): array
    {
        $group = $task->task_group_id
            ? ChecklistTaskGroup::withTrashed()->find($task->task_group_id)
            : null;

        return [
            'task_name' => $task->getTranslations('name'),
            'task_description' => $task->description,
            'task_required' => (bool) $task->required,
            'task_order' => $task->order,
            'task_group_name' => $group?->getTranslations('name'),
            'task_group_order' => $group?->order,
        ];
    }
}
