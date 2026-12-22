<?php

namespace App\Support;

use App\Enums\WorkOrderStatusEnum;
use App\Models\WorkOrder;
use Illuminate\Validation\ValidationException;

/**
 * P1-33 (INT-14, plan 1.E step 5): the task endpoints of a work order only touch the tasks
 * already on it, and nothing changes once the order is waiting for review or closed.
 */
final class WorkOrderTaskEdits
{
    /** @var list<int> */
    public const LOCKED_STATUSES = [
        WorkOrderStatusEnum::PENDING_REVIEW,
        WorkOrderStatusEnum::CLOSED,
    ];

    public static function assertEditable(WorkOrder $workOrder): void
    {
        if (in_array((int) $workOrder->status, self::LOCKED_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'Tasks can\'t be changed on a work order that is waiting for review or closed.',
            ]);
        }
    }

    /**
     * @param  list<int>  $taskIds
     */
    public static function assertAttached(WorkOrder $workOrder, array $taskIds, string $field = 'tasks'): void
    {
        $taskIds = array_values(array_unique(array_map('intval', $taskIds)));

        $attached = $workOrder->maintenanceTasks()
            ->whereIn('maintenance_tasks.id', $taskIds)
            ->pluck('maintenance_tasks.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($attached) !== count($taskIds)) {
            throw ValidationException::withMessages([
                $field => 'One or more tasks are not on this work order.',
            ]);
        }
    }
}
