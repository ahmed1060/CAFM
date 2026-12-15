<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\CorrectiveWorkOrderDepartmentScope;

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
     * (its site and, for correctives, its department under D4).
     */
    public function actOnBehalf(User $user, WorkOrder $workOrder): bool
    {
        if (! $user->can(PermissionEnum::WORK_ORDERS_ACT_ON_BEHALF)) {
            return false;
        }

        if ($workOrder->site_id === null || ! $user->hasAccessToSite((int) $workOrder->site_id)) {
            return false;
        }

        if ((int) $workOrder->work_order_type === WorkOrderTypeEnum::PPM) {
            // PPM department scoping arrives with P1-32.
            return true;
        }

        return CorrectiveWorkOrderDepartmentScope::canAccess($user, $workOrder);
    }

    public function isAssignee(User $user, WorkOrder $workOrder): bool
    {
        return $workOrder->assigned_to !== null && (int) $workOrder->assigned_to === (int) $user->id;
    }
}
