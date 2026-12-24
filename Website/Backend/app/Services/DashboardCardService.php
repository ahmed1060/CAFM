<?php

namespace App\Services;

use App\Enums\AssetStatusEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\WorkOrder;
use App\Support\TranslatableSearch;
use App\Support\WorkOrderLocationSearch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardCardService
{
    public const CARD_SOFT_SERVICES_PPM = 'soft_services_ppm';
    public const CARD_HARD_SERVICES_PPM = 'hard_services_ppm';
    public const CARD_OPEN_PPMS_PENDING = 'open_ppms_pending';
    public const CARD_OPEN_CORRECTIVE = 'open_corrective';
    public const CARD_COMPLETED_PPM = 'completed_ppm';
    public const CARD_COMPLETED_CORRECTIVE = 'completed_corrective';
    public const CARD_PPM_SLA_BREACHES = 'ppm_sla_breaches';
    public const CARD_CORRECTIVE_SLA_BREACHES = 'corrective_sla_breaches';
    public const CARD_ACTIVE_ASSETS = 'active_assets';

    /**
     * @return list<string>
     */
    public static function cardKeys(): array
    {
        return [
            self::CARD_SOFT_SERVICES_PPM,
            self::CARD_HARD_SERVICES_PPM,
            self::CARD_OPEN_PPMS_PENDING,
            self::CARD_OPEN_CORRECTIVE,
            self::CARD_COMPLETED_PPM,
            self::CARD_COMPLETED_CORRECTIVE,
            self::CARD_PPM_SLA_BREACHES,
            self::CARD_CORRECTIVE_SLA_BREACHES,
            self::CARD_ACTIVE_ASSETS,
        ];
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array{start:\Carbon\Carbon,end:\Carbon\Carbon}  $dateRange
     * @return array<string,int>
     */
    public function summary(array $siteIds, array $dateRange): array
    {
        if ($siteIds === []) {
            return [
                self::CARD_SOFT_SERVICES_PPM => 0,
                self::CARD_HARD_SERVICES_PPM => 0,
                self::CARD_OPEN_PPMS_PENDING => 0,
                self::CARD_OPEN_CORRECTIVE => 0,
                self::CARD_COMPLETED_PPM => 0,
                self::CARD_COMPLETED_CORRECTIVE => 0,
                self::CARD_PPM_SLA_BREACHES => 0,
                self::CARD_CORRECTIVE_SLA_BREACHES => 0,
                self::CARD_ACTIVE_ASSETS => 0,
            ];
        }

        $softPpm = $this->baseOpenPpmQuery($siteIds, ServiceClassEnum::SOFT)
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        $hardPpm = $this->baseOpenPpmQuery($siteIds, ServiceClassEnum::HARD)
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        // Every open PPM, also one whose plan and department have no service: the same rows as its list.
        $openPpm = $this->baseOpenPpmQuery($siteIds)
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        $openCorrective = $this->baseOpenCorrectiveQuery($siteIds)
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        $completedPpm = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        $completedCorrective = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        $ppmSlaBreaches = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNull('completed_at')
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->where(function ($q) use ($dateRange) {
                $q->where(function ($inner) use ($dateRange) {
                    $inner->whereNotNull('assignment_expires_at')
                        ->where('assignment_expires_at', '<', now())
                        ->whereBetween('assignment_expires_at', [$dateRange['start'], $dateRange['end']]);
                })->orWhere(function ($inner) use ($dateRange) {
                    $inner->whereNull('assignment_expires_at')
                        ->whereNotNull('ppm_due_date')
                        ->where('ppm_due_date', '<', now())
                        ->whereBetween('ppm_due_date', [$dateRange['start'], $dateRange['end']]);
                });
            })
            ->count();

        $correctiveSlaBreaches = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE)
            ->whereNull('completed_at')
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->whereNotNull('target_resolution_at')
            ->where('target_resolution_at', '<', now())
            ->whereBetween('target_resolution_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        $activeAssets = Asset::query()
            ->whereIn('site_id', $siteIds)
            ->where('status', '!=', AssetStatusEnum::OFFLINE)
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        return [
            self::CARD_SOFT_SERVICES_PPM => $softPpm,
            self::CARD_HARD_SERVICES_PPM => $hardPpm,
            self::CARD_OPEN_PPMS_PENDING => $openPpm,
            self::CARD_OPEN_CORRECTIVE => $openCorrective,
            self::CARD_COMPLETED_PPM => $completedPpm,
            self::CARD_COMPLETED_CORRECTIVE => $completedCorrective,
            self::CARD_PPM_SLA_BREACHES => $ppmSlaBreaches,
            self::CARD_CORRECTIVE_SLA_BREACHES => $correctiveSlaBreaches,
            self::CARD_ACTIVE_ASSETS => $activeAssets,
        ];
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array{start:\Carbon\Carbon,end:\Carbon\Carbon}  $dateRange
     * @return LengthAwarePaginator|Collection<int,mixed>
     */
    public function details(string $cardKey, Request $request, array $siteIds, array $dateRange): LengthAwarePaginator|Collection
    {
        if ($siteIds === []) {
            return collect();
        }

        return match ($cardKey) {
            self::CARD_SOFT_SERVICES_PPM => $this->paginateOrGet(
                $this->openPpmDetailsQuery($request, $siteIds, ServiceClassEnum::SOFT, $dateRange)
            ),
            self::CARD_HARD_SERVICES_PPM => $this->paginateOrGet(
                $this->openPpmDetailsQuery($request, $siteIds, ServiceClassEnum::HARD, $dateRange)
            ),
            self::CARD_OPEN_PPMS_PENDING => $this->paginateOrGet(
                $this->openPpmsPendingDetailsQuery($request, $siteIds, $dateRange)
            ),
            self::CARD_OPEN_CORRECTIVE => $this->paginateOrGet(
                $this->openCorrectiveDetailsQuery($request, $siteIds, $dateRange)
            ),
            self::CARD_COMPLETED_PPM => $this->paginateOrGet(
                $this->completedDetailsQuery($request, $siteIds, $dateRange, WorkOrderTypeEnum::PPM)
            ),
            self::CARD_COMPLETED_CORRECTIVE => $this->paginateOrGet(
                $this->completedDetailsQuery($request, $siteIds, $dateRange, WorkOrderTypeEnum::CORRECTIVE)
            ),
            self::CARD_PPM_SLA_BREACHES => $this->paginateOrGet(
                $this->slaBreachesDetailsQuery($request, $siteIds, $dateRange, WorkOrderTypeEnum::PPM)
            ),
            self::CARD_CORRECTIVE_SLA_BREACHES => $this->paginateOrGet(
                $this->slaBreachesDetailsQuery($request, $siteIds, $dateRange, WorkOrderTypeEnum::CORRECTIVE)
            ),
            self::CARD_ACTIVE_ASSETS => $this->paginateOrGet(
                $this->activeAssetsDetailsQuery($request, $siteIds, $dateRange)
            ),
            default => collect(),
        };
    }

    /**
     * @param  Builder|QueryBuilder  $query
     * @return LengthAwarePaginator|Collection<int,mixed>
     */
    private function paginateOrGet(Builder|QueryBuilder $query): LengthAwarePaginator|Collection
    {
        // P1-39 (PERF-01, contract C6): card details are always paged, capped at 100 rows.
        $perPage = max(1, min(100, (int) request()->input('per_page', request()->filled('page') ? 15 : 100)));

        return $query->paginate($perPage);
    }

    /**
     * @param  array<int>  $siteIds
     */
    private function baseOpenPpmQuery(array $siteIds, ?int $serviceClass = null): Builder
    {
        return WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id')
            ->whereNull('completed_at')
            ->whereIn('status', [
                WorkOrderStatusEnum::SUBMITTED,
                WorkOrderStatusEnum::ASSIGNED,
                WorkOrderStatusEnum::RESPONDING,
                WorkOrderStatusEnum::IN_PROGRESS,
            ])
            ->when($serviceClass !== null, fn (Builder $q) => $q->whereHas('ppmPlan', fn (Builder $p) => $p->ofServiceClass($serviceClass)));
    }

    /**
     * @param  array<int>  $siteIds
     */
    private function baseOpenCorrectiveQuery(array $siteIds): Builder
    {
        return WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE)
            ->whereIn('status', [
                WorkOrderStatusEnum::SUBMITTED,
                WorkOrderStatusEnum::ASSIGNED,
                WorkOrderStatusEnum::RESPONDING,
                WorkOrderStatusEnum::IN_PROGRESS,
                WorkOrderStatusEnum::ON_HOLD,
                WorkOrderStatusEnum::PENDING_REVIEW,
                WorkOrderStatusEnum::REASSIGNED,
            ]);
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array{start:\Carbon\Carbon,end:\Carbon\Carbon}  $dateRange
     */
    private function openPpmDetailsQuery(Request $request, array $siteIds, int $serviceClass, array $dateRange): Builder|QueryBuilder
    {
        $query = $this->baseOpenPpmQuery($siteIds, $serviceClass)
            ->with(['ppmPlan', 'department', 'asset', 'site', 'assignedTo', 'systemLogs.actor.roles'])
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $this->applyWorkOrderSearchKey($query, $request);

        return $query;
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array{start:\Carbon\Carbon,end:\Carbon\Carbon}  $dateRange
     */
    private function openPpmsPendingDetailsQuery(Request $request, array $siteIds, array $dateRange): Builder|QueryBuilder
    {
        $query = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id')
            ->whereNull('completed_at')
            ->whereIn('status', [
                WorkOrderStatusEnum::SUBMITTED,
                WorkOrderStatusEnum::ASSIGNED,
                WorkOrderStatusEnum::RESPONDING,
                WorkOrderStatusEnum::IN_PROGRESS,
            ])
            ->with(['ppmPlan', 'department', 'asset', 'site', 'assignedTo', 'systemLogs.actor.roles'])
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $this->applyWorkOrderSearchKey($query, $request);

        return $query;
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array{start:\Carbon\Carbon,end:\Carbon\Carbon}  $dateRange
     */
    private function openCorrectiveDetailsQuery(Request $request, array $siteIds, array $dateRange): Builder|QueryBuilder
    {
        $query = $this->baseOpenCorrectiveQuery($siteIds)
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->with(['reportedBy', 'assignedTo', 'systemLogs.actor.roles', 'building', 'floor', 'unit', 'site'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        if ($request->filled('building_id')) {
            $query->where('building_id', (int) $request->input('building_id'));
        }

        if ($request->filled('unit_id')) {
            $query->where('unit_id', (int) $request->input('unit_id'));
        }

        $searchKey = trim((string) $request->input('search_key', ''));
        if ($searchKey !== '') {
            WorkOrderLocationSearch::apply($query, $searchKey);
        }

        return $query;
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array{start:\Carbon\Carbon,end:\Carbon\Carbon}  $dateRange
     */
    private function completedDetailsQuery(Request $request, array $siteIds, array $dateRange, int $workOrderType): Builder|QueryBuilder
    {
        $query = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->where('work_order_type', $workOrderType)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$dateRange['start'], $dateRange['end']])
            ->with(['reportedBy', 'assignedTo', 'site', 'ppmPlan', 'department'])
            ->orderByDesc('completed_at');

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $this->applyWorkOrderTextSearch($query, $request);

        return $query;
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array{start:\Carbon\Carbon,end:\Carbon\Carbon}  $dateRange
     */
    private function slaBreachesDetailsQuery(Request $request, array $siteIds, array $dateRange, int $workOrderType): Builder|QueryBuilder
    {
        $dateColumn = $workOrderType === WorkOrderTypeEnum::PPM ? 'ppm_due_date' : 'target_resolution_at';

        $query = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->where('work_order_type', $workOrderType)
            ->whereNull('completed_at')
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->whereNotNull($dateColumn)
            ->where($dateColumn, '<', now())
            ->whereBetween($dateColumn, [$dateRange['start'], $dateRange['end']])
            ->with(['reportedBy', 'assignedTo', 'site', 'ppmPlan', 'department'])
            ->orderByDesc($dateColumn);

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $this->applyWorkOrderTextSearch($query, $request);

        return $query;
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array{start:\Carbon\Carbon,end:\Carbon\Carbon}  $dateRange
     */
    private function activeAssetsDetailsQuery(Request $request, array $siteIds, array $dateRange): Builder|QueryBuilder
    {
        $query = Asset::query()
            ->whereIn('site_id', $siteIds)
            ->where('status', '!=', AssetStatusEnum::OFFLINE)
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->with(['site', 'category.parent.parent'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $searchKey = trim((string) $request->input('search_key', ''));
        if ($searchKey !== '') {
            $query->where(function (Builder $q) use ($searchKey) {
                TranslatableSearch::whereLike($q, 'serial_number', $searchKey);
                TranslatableSearch::whereLike($q, 'manufacturer', $searchKey, 'or');
                TranslatableSearch::whereLike($q, 'model', $searchKey, 'or');
                TranslatableSearch::apply($q, ['name'], $searchKey, 'or');
            });
        }

        return $query;
    }

    /**
     * @param  Builder<\App\Models\WorkOrder>|QueryBuilder  $query
     */
    private function applyWorkOrderSearchKey($query, Request $request): void
    {
        $searchKey = trim((string) $request->input('search_key', ''));
        if ($searchKey === '') {
            return;
        }

        $query->where(function (Builder $q) use ($searchKey) {
            TranslatableSearch::whereLike($q, 'wo_number', $searchKey);
            TranslatableSearch::whereLike($q, 'description', $searchKey, 'or');
            $q->orWhereHas('ppmPlan', function (Builder $p) use ($searchKey) {
                TranslatableSearch::whereLike($p, 'plan_number', $searchKey);
                TranslatableSearch::apply($p, ['name'], $searchKey, 'or');
            });
        });
    }

    /**
     * @param  Builder<\App\Models\WorkOrder>|QueryBuilder  $query
     */
    private function applyWorkOrderTextSearch($query, Request $request): void
    {
        $searchKey = trim((string) $request->input('search_key', ''));
        if ($searchKey === '') {
            return;
        }

        $query->where(function (Builder $q) use ($searchKey) {
            TranslatableSearch::whereLike($q, 'wo_number', $searchKey);
            TranslatableSearch::whereLike($q, 'description', $searchKey, 'or');
        });
    }
}
