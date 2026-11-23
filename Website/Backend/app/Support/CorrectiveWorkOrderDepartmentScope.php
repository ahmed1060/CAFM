<?php

namespace App\Support;

use App\Enums\UserRoleEnum;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Builder;

final class CorrectiveWorkOrderDepartmentScope
{
    /**
     * Admin + Supervisor only see correctives for their assigned department(s).
     *
     * @param  Builder<WorkOrder>  $query
     */
    public static function applyListScope(Builder $query, User $user): void
    {
        if (! self::mustScopeByDepartment($user)) {
            return;
        }

        $departmentIds = $user->getAssignedDepartmentIds();
        if ($departmentIds === []) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->whereIn('department_id', $departmentIds);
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
        if (! self::mustScopeByDepartment($user)) {
            return true;
        }

        if ($workOrder->department_id === null) {
            return false;
        }

        $departmentIds = $user->getAssignedDepartmentIds();
        if ($departmentIds === []) {
            return false;
        }

        return in_array((int) $workOrder->department_id, $departmentIds, true);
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
        return $user->isCompanyAdmin() || $user->hasRole(UserRoleEnum::SUPERVISOR);
    }
}
