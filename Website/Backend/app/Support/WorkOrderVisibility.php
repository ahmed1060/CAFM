<?php

namespace App\Support;

use App\Enums\UserRoleEnum;
use App\Models\PpmPlan;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Builder;

/**
 * P1-32 (CLS-04, D4): the one rule for who sees which work orders, corrective and PPM alike.
 *
 * - Site: the work order's site must be one of the user's sites (super admins see every site).
 * - Department: company admins and supervisors see only their own departments' work orders.
 *   Site managers, technicians, clients and super admins are not department-scoped.
 *
 * Every list, count, page and action uses this, so they all agree. PPM plans follow the same
 * department rule through their own department (D3).
 */
final class WorkOrderVisibility
{
    public static function mustScopeByDepartment(?User $user): bool
    {
        if ($user === null || $user->isSuperAdmin()) {
            return false;
        }

        return $user->isCompanyAdmin() || $user->hasRole(UserRoleEnum::SUPERVISOR);
    }

    /**
     * Site and department scope.
     *
     * @param  Builder<WorkOrder>  $query
     * @return Builder<WorkOrder>
     */
    public static function scope(Builder $query, ?User $user): Builder
    {
        if ($user === null) {
            return $query;
        }

        $siteIds = $user->getAllowedSiteIds();
        if ($siteIds !== null) {
            $siteIds = array_values(array_unique(array_map('intval', $siteIds)));
            if ($siteIds === []) {
                return $query->whereRaw('0 = 1');
            }
            $query->whereIn($query->qualifyColumn('site_id'), $siteIds);
        }

        return self::scopeDepartment($query, $user);
    }

    /**
     * Department scope only, for queries that already limit the site.
     *
     * @param  Builder<WorkOrder>  $query
     * @return Builder<WorkOrder>
     */
    public static function scopeDepartment(Builder $query, ?User $user): Builder
    {
        if (! self::mustScopeByDepartment($user)) {
            return $query;
        }

        $departmentIds = $user->getAssignedDepartmentIds();
        if ($departmentIds === []) {
            return $query->whereRaw('0 = 1');
        }

        return $query->whereIn($query->qualifyColumn('department_id'), $departmentIds);
    }

    public static function canSee(?User $user, WorkOrder $workOrder): bool
    {
        if ($user === null) {
            return false;
        }

        if (! $user->isSuperAdmin()) {
            if ($workOrder->site_id === null || ! $user->hasAccessToSite((int) $workOrder->site_id)) {
                return false;
            }
        }

        return self::canSeeDepartment($user, $workOrder);
    }

    public static function canSeeDepartment(?User $user, WorkOrder|PpmPlan $workOrder): bool
    {
        if (! self::mustScopeByDepartment($user)) {
            return true;
        }

        if ($workOrder->department_id === null) {
            return false;
        }

        return in_array((int) $workOrder->department_id, $user->getAssignedDepartmentIds(), true);
    }
}
