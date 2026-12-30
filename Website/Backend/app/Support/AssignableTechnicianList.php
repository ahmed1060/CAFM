<?php

namespace App\Support;

use App\Enums\WorkOrderStatusEnum;
use App\Http\Resources\Dashboard\UserResource;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Shared assign-screen technician listing (corrective + open PPM).
 */
final class AssignableTechnicianList
{
    /**
     * Sites used to list technicians. site_id is never required.
     * Explicit site_id must be a site this account can access.
     * Otherwise the work order site is used, then the account's allowed sites.
     * Null means every site (super admin with no site context).
     *
     * @return list<int>|null
     */
    public static function resolveSiteIds(Request $request, User $user, ?WorkOrder $workOrder): ?array
    {
        $workOrderSiteId = $workOrder?->site_id !== null ? (int) $workOrder->site_id : null;

        if ($request->filled('site_id')) {
            $requestedSiteId = (int) $request->input('site_id');
            if (! $user->hasAccessToSite($requestedSiteId)) {
                abort(403, 'You do not have access to this site.');
            }
            if ($workOrderSiteId !== null && $requestedSiteId !== $workOrderSiteId) {
                abort(403, 'You do not have access to this site.');
            }

            return [$requestedSiteId];
        }

        if ($workOrderSiteId !== null && $user->hasAccessToSite($workOrderSiteId)) {
            return [$workOrderSiteId];
        }

        if ($user->isSuperAdmin()) {
            return null;
        }

        return $user->getAllowedSiteIds() ?? [];
    }

    /**
     * @param  list<int>  $forcedDepartmentIds
     * @param  list<int>|null  $siteIds
     * @return array{technicians: list<array<string, mixed>>, meta: array{total: int, current_page: int, per_page: int}}
     */
    public static function paginatedPayload(
        Request $request,
        User $user,
        ?array $siteIds,
        array $forcedDepartmentIds = []
    ): array {
        $requestedDepartmentId = $request->filled('department_id')
            ? (int) $request->input('department_id')
            : null;

        $query = CorrectiveAssignableTechnicians::query(
            $user,
            $siteIds,
            $forcedDepartmentIds,
            $requestedDepartmentId
        )
            ->with(['currentSiteById', 'assignedSites', 'assignedDepartments', 'department', 'roles'])
            ->orderBy('first_name')
            ->orderBy('last_name');

        self::applySearchKey($query, $request->input('search_key'));

        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $page = max(1, (int) $request->input('page', 1));
        /** @var LengthAwarePaginator $paginator */
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        self::attachStats($paginator->getCollection(), $siteIds);

        $technicians = UserResource::collection($paginator->getCollection())->resolve();

        // D22: data and a full meta; "technicians" stays while an app build that reads it is in use.
        return [
            'technicians' => $technicians,
            'data' => $technicians,
            'meta' => PageMeta::of($paginator),
        ];
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<User>  $query
     */
    public static function applySearchKey($query, mixed $searchKey): void
    {
        if ($searchKey === null || $searchKey === '') {
            return;
        }

        $term = trim((string) $searchKey);
        if ($term === '') {
            return;
        }

        $query->where(function ($q) use ($term) {
            TranslatableSearch::whereLike($q, 'users.first_name', $term);
            TranslatableSearch::whereLike($q, 'users.middle_name', $term, 'or');
            TranslatableSearch::whereLike($q, 'users.last_name', $term, 'or');
            TranslatableSearch::whereLike($q, 'users.email', $term, 'or');
        });
    }

    /**
     * @param  Collection<int, User>  $technicians
     * @param  list<int>|null  $siteIds
     */
    public static function attachStats(Collection $technicians, ?array $siteIds): void
    {
        if ($technicians->isEmpty() || $siteIds === []) {
            return;
        }

        $technicianIds = $technicians->pluck('id')->all();

        $statusOpen = [
            WorkOrderStatusEnum::ASSIGNED,
            WorkOrderStatusEnum::RESPONDING,
            WorkOrderStatusEnum::IN_PROGRESS,
            WorkOrderStatusEnum::ON_HOLD,
            WorkOrderStatusEnum::PENDING_REVIEW,
            WorkOrderStatusEnum::REASSIGNED,
        ];

        $statsByTechnician = WorkOrder::query()
            ->when($siteIds !== null, fn ($query) => $query->whereIn('site_id', $siteIds))
            ->selectRaw('assigned_to, COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN status = ' . WorkOrderStatusEnum::CLOSED . ' THEN 1 ELSE 0 END) as completed_count')
            ->selectRaw('SUM(CASE WHEN status IN (' . implode(',', $statusOpen) . ') THEN 1 ELSE 0 END) as active_count')
            ->whereIn('assigned_to', $technicianIds)
            ->groupBy('assigned_to')
            ->get()
            ->keyBy('assigned_to');

        foreach ($technicians as $technician) {
            $stats = $statsByTechnician->get($technician->id);

            $total = $stats->total_count ?? 0;
            $completed = $stats->completed_count ?? 0;
            $active = $stats->active_count ?? 0;
            $completionRate = $total > 0 ? round(($completed / $total) * 100) : 0;

            $technician->active_corrective_work_orders = $active;
            $technician->total_corrective_work_orders = $total;
            $technician->completed_corrective_work_orders = $completed;
            $technician->corrective_completion_rate = $completionRate;
        }
    }
}
