<?php

namespace App\Support;

use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Builder;

/**
 * Department part of {@see WorkOrderVisibility}, kept under its old name for existing callers.
 * P1-32: the same rule now applies to PPM work orders.
 */
final class CorrectiveWorkOrderDepartmentScope
{
    /**
     * @param  Builder<WorkOrder>  $query
     */
    public static function applyListScope(Builder $query, User $user): void
    {
        WorkOrderVisibility::scopeDepartment($query, $user);
    }

    /**
     * @deprecated Use applyListScope()
     *
     * @param  Builder<WorkOrder>  $query
     */
    public static function applySupervisorScope(Builder $query, User $user): void
    {
        self::applyListScope($query, $user);
    }

    public static function canAccess(User $user, WorkOrder $workOrder): bool
    {
        return WorkOrderVisibility::canSeeDepartment($user, $workOrder);
    }

    /**
     * @deprecated Use canAccess()
     */
    public static function supervisorCanAccess(User $user, WorkOrder $workOrder): bool
    {
        return self::canAccess($user, $workOrder);
    }

    public static function mustScopeByDepartment(User $user): bool
    {
        return WorkOrderVisibility::mustScopeByDepartment($user);
    }
}
