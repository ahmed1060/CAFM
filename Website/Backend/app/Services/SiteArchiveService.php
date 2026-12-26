<?php

namespace App\Services;

use App\Enums\PpmPlanStatusEnum;
use App\Enums\SystemLogAction;
use App\Enums\WorkOrderStatusEnum;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Floor;
use App\Models\PpmPlan;
use App\Models\Scopes\HideArchivedSites;
use App\Models\Site;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * P1-27 (DB-04): deleting a site happens in two steps (owner decision, 15 Dec).
 *
 * 1. archive(): the first delete freezes the site. It disappears for everyone but
 *    the super admin's archive list. Active PPM plans pause, open work orders keep
 *    their state with the SLA on hold, and memberships stay saved but hidden.
 *    Users whose current site it was move to another site of theirs; a user with
 *    no other site cannot sign in until the site is restored.
 * 2. delete(): deleting an archived site removes everything under it: assets,
 *    buildings, floors, zones, units, PPM plans and memberships. Work orders,
 *    incidents and work permits stay as history.
 *
 * restore() undoes step 1: only the plans the archive paused turn back on, and
 * only the work orders it froze resume their SLA.
 */
class SiteArchiveService
{
    public function __construct(private SystemLogService $systemLogService)
    {
    }

    /** Archived sites only (super admin archive list). */
    public static function archivedQuery(): Builder
    {
        return Site::query()
            ->withoutGlobalScope(HideArchivedSites::class)
            ->whereNotNull('archived_at');
    }

    public function archive(Site $site, ?User $actor = null): Site
    {
        return DB::transaction(function () use ($site, $actor) {
            $site = Site::query()->whereKey($site->getKey())->lockForUpdate()->firstOrFail();
            $now = now();

            $site->forceFill([
                'archived_at' => $now,
                'archived_by' => $actor?->getKey(),
            ])->save();

            $plansPaused = PpmPlan::query()
                ->where('site_id', $site->getKey())
                ->where('status', PpmPlanStatusEnum::ACTIVE)
                ->update([
                    'status' => PpmPlanStatusEnum::PAUSED,
                    'paused_by_site_archive' => true,
                    'updated_at' => $now,
                ]);

            // Work orders already on hold keep their own hold; the rest freeze now.
            $workOrdersFrozen = WorkOrder::query()
                ->where('site_id', $site->getKey())
                ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
                ->whereNull('on_hold_started_at')
                ->update([
                    'on_hold_started_at' => $now,
                    'frozen_by_site_archive' => true,
                    'updated_at' => $now,
                ]);

            $usersMoved = 0;
            $usersWithoutSite = 0;
            User::query()
                ->where('current_site_id', $site->getKey())
                ->get()
                ->each(function (User $user) use ($site, &$usersMoved, &$usersWithoutSite) {
                    $otherSiteId = $this->otherSiteOf($user, (int) $site->getKey());

                    if ($otherSiteId === null) {
                        // Kept on purpose: sign-in reports the site as inactive until a restore.
                        $usersWithoutSite++;

                        return;
                    }

                    $user->forceFill(['current_site_id' => $otherSiteId])->saveQuietly();
                    $usersMoved++;
                });

            $this->systemLogService->recordForSubject(
                SystemLogAction::SITE_ARCHIVED,
                $site,
                null,
                ['archived_at' => $now->toIso8601String()],
                [
                    'ppm_plans_paused' => $plansPaused,
                    'work_orders_frozen' => $workOrdersFrozen,
                    'users_moved' => $usersMoved,
                    'users_without_other_site' => $usersWithoutSite,
                ],
                $actor?->getKey(),
                $actor ? User::class : null,
            );

            return $site->fresh() ?? $site;
        });
    }

    public function restore(Site $site, ?User $actor = null): Site
    {
        return DB::transaction(function () use ($site, $actor) {
            $site = self::archivedQuery()->whereKey($site->getKey())->lockForUpdate()->firstOrFail();
            $now = now();

            $site->forceFill(['archived_at' => null, 'archived_by' => null])->save();

            $plansResumed = PpmPlan::query()
                ->where('site_id', $site->getKey())
                ->where('paused_by_site_archive', true)
                ->update([
                    'status' => PpmPlanStatusEnum::ACTIVE,
                    'paused_by_site_archive' => false,
                    'updated_at' => $now,
                ]);

            $workOrdersResumed = 0;
            WorkOrder::query()
                ->where('site_id', $site->getKey())
                ->where('frozen_by_site_archive', true)
                ->get()
                ->each(function (WorkOrder $workOrder) use (&$workOrdersResumed) {
                    $this->resumeFrozenSla($workOrder);
                    $workOrdersResumed++;
                });

            $this->systemLogService->recordForSubject(
                SystemLogAction::SITE_RESTORED,
                $site,
                null,
                null,
                [
                    'ppm_plans_resumed' => $plansResumed,
                    'work_orders_resumed' => $workOrdersResumed,
                ],
                $actor?->getKey(),
                $actor ? User::class : null,
            );

            return $site->fresh() ?? $site;
        });
    }

    /** Second delete: only an archived site can be deleted for good. */
    public function delete(Site $site, ?User $actor = null): void
    {
        DB::transaction(function () use ($site, $actor) {
            $site = self::archivedQuery()->whereKey($site->getKey())->lockForUpdate()->firstOrFail();
            $siteId = (int) $site->getKey();

            $buildingIds = Building::query()->where('site_id', $siteId)->pluck('id');

            $counts = [
                'assets' => Asset::query()->where('site_id', $siteId)->delete(),
                'floors' => Floor::query()->whereIn('building_id', $buildingIds)->delete(),
                'units' => Unit::query()->where('site_id', $siteId)->delete(),
                'zones' => Zone::query()->where('site_id', $siteId)->delete(),
                'buildings' => Building::query()->where('site_id', $siteId)->delete(),
                'ppm_plans' => PpmPlan::query()->where('site_id', $siteId)->delete(),
                'memberships' => DB::table('site_memberships')->where('site_id', $siteId)->delete(),
            ];

            User::query()->where('current_site_id', $siteId)->update(['current_site_id' => null]);

            $this->systemLogService->recordForSubject(
                SystemLogAction::SITE_DELETED,
                $site,
                null,
                null,
                $counts,
                $actor?->getKey(),
                $actor ? User::class : null,
            );

            $site->delete();
        });
    }

    /** Another site of this user's that is not archived or deleted, primary first. */
    private function otherSiteOf(User $user, int $excludedSiteId): ?int
    {
        $siteId = DB::table('site_memberships')
            ->join('sites', 'sites.id', '=', 'site_memberships.site_id')
            ->where('site_memberships.user_id', $user->getKey())
            ->where('site_memberships.site_id', '!=', $excludedSiteId)
            ->whereNull('sites.archived_at')
            ->whereNull('sites.deleted_at')
            ->orderByDesc('site_memberships.is_primary')
            ->orderBy('site_memberships.id')
            ->value('site_memberships.site_id');

        return $siteId !== null ? (int) $siteId : null;
    }

    /** Same SLA arithmetic as a normal resume from hold: targets move by the frozen time. */
    private function resumeFrozenSla(WorkOrder $workOrder): void
    {
        $updates = ['frozen_by_site_archive' => false, 'on_hold_started_at' => null];

        if ($workOrder->on_hold_started_at) {
            $frozenMinutes = (int) $workOrder->on_hold_started_at->diffInMinutes(now(), true);
            $updates['sla_frozen_minutes'] = (int) ($workOrder->sla_frozen_minutes ?? 0) + $frozenMinutes;

            if ($workOrder->target_response_at) {
                $updates['target_response_at'] = $workOrder->target_response_at->copy()->addMinutes($frozenMinutes);
            }

            if ($workOrder->target_resolution_at) {
                $updates['target_resolution_at'] = $workOrder->target_resolution_at->copy()->addMinutes($frozenMinutes);
            }
        }

        $workOrder->forceFill($updates)->saveQuietly();
    }
}
