<?php

namespace App\Services\Industrial;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\User;
use App\Models\WorkOrderPart;
use App\Support\SiteNotificationRecipients;
use Illuminate\Database\Eloquent\Builder;

/**
 * Warehouse, part 2 (step 5.1, decisions Q1 and Q2 of docs/v7/WAREHOUSE-DESIGN.md): who hands parts
 * out of a site's stock and takes them back.
 *
 *   the site has a store keeper   the keeper only (and the super admin): the person who approves a
 *                                 part is not the person who hands it out
 *   it has none                   whoever holds warehouse.move, or the approvers as before
 *
 * Permissions belong to a role, so they are the same on every site. The rule looks at the site, so
 * giving the supervisors warehouse.move for a site with no keeper doesn't open the others.
 */
class StoreKeepers
{
    /**
     * The site's store keepers who can work today: active, and their role still moves the stock.
     *
     * @return Builder<User>
     */
    public function of(int $siteId): Builder
    {
        return SiteNotificationRecipients::withPermission(User::query(), PermissionEnum::WAREHOUSE_MOVE)
            ->where('users.status', UserStatusEnum::ACTIVE)
            ->where('users.is_system', false)
            ->whereHas('roles', fn ($r) => $r->where('name', UserRoleEnum::STORE_KEEPER))
            ->where(fn (Builder $q) => $q
                ->where('users.current_site_id', $siteId)
                ->orWhereHas('assignedSites', fn ($s) => $s->where('sites.id', $siteId)));
    }

    /** May this user issue parts of the site's stock and take them back? Their access to the site is checked elsewhere. */
    public function mayHandOut(User $user, int $siteId): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        if ($user->hasRole(UserRoleEnum::STORE_KEEPER)) {
            return $user->can(PermissionEnum::WAREHOUSE_MOVE);
        }

        return ($user->can(PermissionEnum::WAREHOUSE_MOVE) || $user->can(PermissionEnum::WORK_ORDER_PARTS_APPROVE))
            && ! $this->of($siteId)->exists();
    }

    /**
     * The same for parts on work orders, for the buttons: one question per site, not per part. A
     * Facility part has no stock, so its approver issues it as before.
     *
     * @param  iterable<WorkOrderPart>  $parts  with their work order loaded
     */
    public function mark(iterable $parts, User $user): void
    {
        $bySite = [];
        foreach ($parts as $part) {
            $siteId = (int) $part->workOrder?->site_id;
            $part->mayHandOut = $part->spare_part_id === null
                ? $user->can(PermissionEnum::WORK_ORDER_PARTS_APPROVE)
                : ($bySite[$siteId] ??= $this->mayHandOut($user, $siteId));
        }
    }
}
