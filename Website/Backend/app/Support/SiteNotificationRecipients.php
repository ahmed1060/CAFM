<?php

namespace App\Support;

use App\Enums\UserRoleEnum;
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
}
