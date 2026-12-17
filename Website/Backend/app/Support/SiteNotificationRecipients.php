<?php

namespace App\Support;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Users who should receive site-scoped notifications (work order created, summaries, etc.).
 *
 * P1-35 (FRM-15): the same people who can open the site. Supervisors, site managers, company
 * admins and super admins count when the site is their current site or one of their site
 * memberships (the rule `User::hasAccessToSite` uses). A company admin with no tie to this
 * site no longer hears about it just because it is in their company.
 */
class SiteNotificationRecipients
{
    /**
     * @return Builder<User>
     */
    public static function queryForSite(int $siteId): Builder
    {
        return User::query()
            // P1-34 (INT-18): only active accounts hear about the site (deleted ones are left out
            // by the model's soft deletes).
            ->where('users.status', UserStatusEnum::ACTIVE)
            ->where('users.is_system', false)
            ->whereHas('roles', fn ($r) => $r->whereIn('name', [
                UserRoleEnum::SUPERVISOR,
                UserRoleEnum::SITE_MANAGER,
                UserRoleEnum::ADMIN,
                UserRoleEnum::SUPER_ADMIN,
            ]))
            ->where(fn (Builder $q) => $q
                ->where('users.current_site_id', $siteId)
                ->orWhereHas('assignedSites', fn ($s) => $s->where('sites.id', $siteId)));
    }

    /**
     * P1-32 (FRM-16, D4): the site's recipients who may see work in this department. Company
     * admins and supervisors only hear about their own departments; site managers and super
     * admins hear about every department at their site. With no department, department-scoped
     * users hear nothing (they could not open the work order either).
     *
     * @return Builder<User>
     */
    public static function queryForSiteAndDepartment(int $siteId, ?int $departmentId): Builder
    {
        return self::queryForSite($siteId)->where(function (Builder $q) use ($departmentId) {
            $q->whereDoesntHave('roles', fn ($r) => $r->whereIn('name', [UserRoleEnum::ADMIN, UserRoleEnum::SUPERVISOR]))
                ->orWhereHas('roles', fn ($r) => $r->where('name', UserRoleEnum::SUPER_ADMIN));

            if ($departmentId !== null) {
                $q->orWhere('users.department_id', $departmentId)
                    ->orWhereHas('assignedDepartments', fn ($d) => $d->where('departments.id', $departmentId));
            }
        });
    }

    /**
     * Users who hold a permission through a role or directly.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public static function withPermission(Builder $query, string $permission): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->whereHas('roles.permissions', fn ($p) => $p->where('name', $permission))
            ->orWhereHas('permissions', fn ($p) => $p->where('name', $permission)));
    }
}
