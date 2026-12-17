<?php

namespace App\Support;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Users who should receive site-scoped notifications (work order created, etc.).
 *
 * Site managers and supervisors are matched via site_memberships.
 * Company admins often are not on site_memberships; they are included via current_site_id
 * or any site assignment in the same company as the work order site.
 */
class SiteNotificationRecipients
{
    /**
     * @return Builder<User>
     */
    public static function queryForSite(int $siteId): Builder
    {
        $companyId = Site::query()->whereKey($siteId)->value('company_id');

        return User::query()
            // P1-34 (INT-18): only active accounts hear about the site (deleted ones are left out
            // by the model's soft deletes).
            ->where('users.status', UserStatusEnum::ACTIVE)
            ->where(function (Builder $outer) use ($siteId, $companyId) {
                $outer->where(function (Builder $q) use ($siteId) {
                    $q->whereHas('roles', fn ($r) => $r->whereIn('name', [
                        UserRoleEnum::SUPERVISOR,
                        UserRoleEnum::SITE_MANAGER,
                    ]))
                        ->whereHas('assignedSites', fn ($s) => $s->where('sites.id', $siteId));
                });

                if ($companyId !== null) {
                    $outer->orWhere(function (Builder $q) use ($companyId, $siteId) {
                        $q->whereHas('roles', fn ($r) => $r->where('name', UserRoleEnum::ADMIN))
                            ->where(function (Builder $q2) use ($companyId, $siteId) {
                                $q2->where('current_site_id', $siteId)
                                    ->orWhereHas('assignedSites', fn ($s) => $s->where('sites.company_id', $companyId));
                            });
                    });
                }

                $outer->orWhere(function (Builder $q) use ($siteId) {
                    $q->whereHas('roles', fn ($r) => $r->where('name', UserRoleEnum::SUPER_ADMIN))
                        ->where(function (Builder $q2) use ($siteId) {
                            $q2->where('current_site_id', $siteId)
                                ->orWhereHas('assignedSites', fn ($s) => $s->where('sites.id', $siteId));
                        });
                });
            });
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
