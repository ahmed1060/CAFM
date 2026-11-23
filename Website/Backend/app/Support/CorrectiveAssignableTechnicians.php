<?php

namespace App\Support;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared query rules for technicians shown on corrective create/assign UIs.
 */
final class CorrectiveAssignableTechnicians
{
    /**
     * @param  int|list<int>|null  $siteIds  One site, several sites, or null for every site (super admin with no site context).
     * @param  list<int>  $forcedDepartmentIds  When non-empty, only these departments (e.g. WO department).
     * @return Builder<User>
     */
    public static function query(User $assigner, int|array|null $siteIds = null, array $forcedDepartmentIds = [], ?int $requestedDepartmentId = null): Builder
    {
        $assignerDepartmentIds = $assigner->getAssignedDepartmentIds();
        $mustScopeByDepartment = $assigner->isCompanyAdmin() || $assigner->hasRole(UserRoleEnum::SUPERVISOR);

        $departmentIds = self::resolveDepartmentIds(
            $assignerDepartmentIds,
            $mustScopeByDepartment,
            $forcedDepartmentIds,
            $requestedDepartmentId
        );

        $siteIds = self::normalizeSiteIds($siteIds);

        $query = User::query()
            ->where('users.status', UserStatusEnum::ACTIVE)
            ->whereHas('roles', function ($q) {
                $q->where('name', UserRoleEnum::TECHNICIAN);
            });

        if ($siteIds === []) {
            $query->whereRaw('0 = 1');
        } elseif ($siteIds !== null) {
            $query->where(function ($q) use ($siteIds) {
                $q->whereHas('assignedSites', function ($sq) use ($siteIds) {
                    $sq->whereIn('sites.id', $siteIds);
                })->orWhereIn('users.current_site_id', $siteIds);
            });
        }

        // Admin/Supervisor with no department: never list technicians.
        if ($mustScopeByDepartment && $assignerDepartmentIds === []) {
            $query->whereRaw('0 = 1');

            return $query;
        }

        // If we resolved a department scope (WO / assigner / request), enforce it.
        // Empty after intersection = no visible technicians.
        if ($mustScopeByDepartment || $forcedDepartmentIds !== [] || $requestedDepartmentId !== null) {
            if ($departmentIds === []) {
                $query->whereRaw('0 = 1');

                return $query;
            }

            $query->where(function ($deptQuery) use ($departmentIds) {
                $deptQuery->whereIn('users.department_id', $departmentIds)
                    ->orWhereHas('assignedDepartments', function ($q) use ($departmentIds) {
                        $q->whereIn('departments.id', $departmentIds);
                    });
            });
        }

        return $query;
    }

    /**
     * @param  list<int>  $assignerDepartmentIds
     * @param  list<int>  $forcedDepartmentIds
     * @return list<int>
     */
    public static function resolveDepartmentIds(
        array $assignerDepartmentIds,
        bool $mustScopeByDepartment,
        array $forcedDepartmentIds = [],
        ?int $requestedDepartmentId = null
    ): array {
        $forcedDepartmentIds = array_values(array_unique(array_map('intval', $forcedDepartmentIds)));

        if ($requestedDepartmentId !== null) {
            if ($mustScopeByDepartment && ! in_array($requestedDepartmentId, $assignerDepartmentIds, true)) {
                return [];
            }
            if ($forcedDepartmentIds !== [] && ! in_array($requestedDepartmentId, $forcedDepartmentIds, true)) {
                return [];
            }

            return [$requestedDepartmentId];
        }

        if ($forcedDepartmentIds !== []) {
            if ($mustScopeByDepartment) {
                return array_values(array_intersect($forcedDepartmentIds, $assignerDepartmentIds));
            }

            return $forcedDepartmentIds;
        }

        return $mustScopeByDepartment ? $assignerDepartmentIds : [];
    }

    /**
     * @param  int|list<int>|null  $siteIds
     * @return list<int>|null  null means no site filter
     */
    private static function normalizeSiteIds(int|array|null $siteIds): ?array
    {
        if ($siteIds === null) {
            return null;
        }

        $ids = is_int($siteIds) ? [$siteIds] : $siteIds;

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    /**
     * Department IDs forced by a corrective work order (empty if WO has no department).
     *
     * @return list<int>
     */
    public static function departmentIdsForWorkOrder(?WorkOrder $workOrder): array
    {
        if (! $workOrder || $workOrder->department_id === null) {
            return [];
        }

        return [(int) $workOrder->department_id];
    }
}
