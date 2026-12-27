<?php

namespace App\Support;

use App\Enums\UserRoleEnum;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * P1-29 (INT-08): company admins, supervisors and technicians must belong to at least one
 * live department, or the requests they should see and work on fall through the gaps.
 */
class StaffDepartments
{
    public const MESSAGE = 'Admins, supervisors and technicians must belong to at least one department.';

    public const COMPANY_MESSAGE = "Choose active departments of the user's own company.";

    /** @var string[] */
    public const ROLES = [UserRoleEnum::ADMIN, UserRoleEnum::SUPERVISOR, UserRoleEnum::TECHNICIAN];

    public static function needsDepartment(?string $role): bool
    {
        return $role !== null && in_array($role, self::ROLES, true);
    }

    /**
     * Department ids in a create/update payload, or null when the payload does not touch departments.
     *
     * @return int[]|null
     */
    public static function fromPayload(array $data): ?array
    {
        if (array_key_exists('department_ids', $data)) {
            return array_values(array_filter(array_map('intval', (array) ($data['department_ids'] ?? []))));
        }

        if (array_key_exists('department_id', $data)) {
            return ($data['department_id'] !== null && $data['department_id'] !== '')
                ? [(int) $data['department_id']]
                : [];
        }

        return null;
    }

    /**
     * The user's live departments today (pivot plus the legacy column).
     *
     * @return int[]
     */
    public static function current(int $userId): array
    {
        $pivot = DB::table('department_user')
            ->join('departments', 'departments.id', '=', 'department_user.department_id')
            ->whereNull('departments.deleted_at')
            ->where('department_user.user_id', $userId)
            ->pluck('departments.id')
            ->all();

        $legacy = DB::table('users')
            ->join('departments', 'departments.id', '=', 'users.department_id')
            ->whereNull('departments.deleted_at')
            ->where('users.id', $userId)
            ->pluck('departments.id')
            ->all();

        return array_values(array_unique(array_map('intval', array_merge($pivot, $legacy))));
    }

    /**
     * Whether a user's departments go with their sites: every department must be offered (D1a)
     * at one of the sites. Company admins and super admins work in the whole company, so the
     * company rule is enough for them.
     *
     * @param  int[]  $departmentIds
     * @param  int[]  $siteIds
     * @return string|null the message for the person, null when everything is fine
     */
    public static function siteProblem(?string $role, array $departmentIds, array $siteIds): ?string
    {
        if ($departmentIds === [] || $siteIds === [] || in_array($role, [UserRoleEnum::ADMIN, UserRoleEnum::SUPER_ADMIN], true)) {
            return null;
        }

        $names = Department::query()
            ->whereIn('id', $departmentIds)
            ->whereNotExists(fn ($offer) => $offer
                ->from('department_site')
                ->whereColumn('department_site.department_id', 'departments.id')
                ->whereIn('department_site.site_id', $siteIds))
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Department $department) => $department->name)
            ->implode(', ');

        return $names === '' ? null : "Not offered at the user's sites: {$names}. Choose departments that these sites offer.";
    }

    /**
     * The same rule for an existing user. A department they already have doesn't block an edit
     * that leaves the sites as they are; when the sites change, all of them are checked.
     *
     * @param  int[]|null  $departmentIds  null when the edit doesn't touch the departments
     * @param  int[]|null  $siteIds  null when the edit doesn't touch the sites
     */
    public static function siteProblemFor(User $user, ?string $role, ?array $departmentIds, ?array $siteIds): ?string
    {
        $currentSites = DB::table('site_memberships')->where('user_id', $user->id)->pluck('site_id')->map(fn ($id) => (int) $id)->all();
        // An empty list of sites leaves the sites unchanged (UserService::updateUser).
        $sites = $siteIds === null || $siteIds === [] ? $currentSites : $siteIds;
        $currentDepartments = self::current((int) $user->id);

        $sitesChange = array_diff($sites, $currentSites) !== [] || array_diff($currentSites, $sites) !== [];
        $toCheck = $departmentIds ?? $currentDepartments;

        return self::siteProblem($role, $sitesChange ? $toCheck : array_values(array_diff($toCheck, $currentDepartments)), $sites);
    }
}
