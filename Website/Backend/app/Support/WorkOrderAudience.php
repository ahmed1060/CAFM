<?php

namespace App\Support;

use App\Enums\UserRoleEnum;
use App\Models\User;
use App\Models\WorkOrder;

/**
 * PERF-FE-06: the users who may see a work order at a site and department, by the same rule
 * every list and page uses ({@see WorkOrderVisibility::canSee()}). Read the other way round:
 * from the work order to its users, for pushing live updates.
 */
final class WorkOrderAudience
{
    /**
     * @return list<int>
     */
    public static function userIds(?int $siteId, ?int $departmentId): array
    {
        $probe = new WorkOrder();
        $probe->site_id = $siteId;
        $probe->department_id = $departmentId;

        $candidates = User::query()
            ->where(function ($query) use ($siteId): void {
                $query->whereHas('roles', fn ($roles) => $roles->where('name', UserRoleEnum::SUPER_ADMIN));

                if ($siteId !== null) {
                    $query->orWhere('current_site_id', $siteId)
                        ->orWhereHas('assignedSites', fn ($sites) => $sites->where('sites.id', $siteId));
                }
            })
            ->with(['roles', 'assignedDepartments'])
            ->get();

        return $candidates
            ->filter(fn (User $user): bool => WorkOrderVisibility::canSee($user, $probe))
            ->map(fn (User $user): int => (int) $user->id)
            ->values()
            ->all();
    }
}
