<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\WorkOrderVisibility;

/**
 * P1-18 (D6): who may execute a work order (respond, start, hold, resume, complete,
 * tick tasks, log parts). Super admins pass through Gate::before.
 */
class WorkOrderPolicy
{
    /**
     * The assignee, or someone allowed to act on the assignee's behalf.
     */
    public function execute(User $user, WorkOrder $workOrder): bool
    {
        return $this->isAssignee($user, $workOrder) || $this->actOnBehalf($user, $workOrder);
    }

    /**
     * D6b: users with work_orders.act_on_behalf who can see the work order
     * (its site and its department under D4, for both work-order types).
     */
    public function actOnBehalf(User $user, WorkOrder $workOrder): bool
    {
        if (! $user->can(PermissionEnum::WORK_ORDERS_ACT_ON_BEHALF)) {
            return false;
        }

        // P1-32: the same site and department rule for corrective and PPM.
        return WorkOrderVisibility::canSee($user, $workOrder);
    }

    public function isAssignee(User $user, WorkOrder $workOrder): bool
    {
        return $workOrder->assigned_to !== null && (int) $workOrder->assigned_to === (int) $user->id;
    }
}
