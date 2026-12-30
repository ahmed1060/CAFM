<?php

namespace App\Http\Controllers\Mobile\Dashboard;

use App\Enums\WorkOrderStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\WorkOrder;
use App\Support\MobileDashboardScope;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MobileDashboardController extends Controller
{
    public function stats(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return $this->showMessage('Unauthenticated.', 401);
        }

        $scope = MobileDashboardScope::resolve($user);
        $siteIds = $scope['site_ids'];

        if ($siteIds === []) {
            return $this->responseWithData([
                'operations_overview' => [
                    'total_orders' => 0,
                    'completed' => 0,
                    'in_progress' => 0,
                    'pending_review' => 0,
                ],
                'monthly_trends' => [],
                'site_performance' => [],
            ]);
        }

        $base = WorkOrder::query()->departmentVisibleTo()->whereIn('site_id', $siteIds);

        $operations = [
            'total_orders' => (clone $base)->count(),
            'completed' => (clone $base)->where('status', WorkOrderStatusEnum::CLOSED)->count(),
            'in_progress' => (clone $base)->where('status', WorkOrderStatusEnum::IN_PROGRESS)->count(),
            'pending_review' => (clone $base)->where('status', WorkOrderStatusEnum::PENDING_REVIEW)->count(),
        ];

        [$monthlyTrends, $rangeStart, $rangeEnd] = $this->monthlyTrendsCurrentYear($siteIds);
        $sitePerformance = $this->sitePerformance($siteIds, $rangeStart, $rangeEnd);

        return $this->responseWithData([
            'operations_overview' => $operations,
            'monthly_trends' => $monthlyTrends,
            'site_performance' => $sitePerformance,
        ]);
    }

    /**
     * @return array{0: array<int, array{month: string, total: int, completed: int}>, 1: Carbon, 2: Carbon}
     */
    private function monthlyTrendsCurrentYear(array $siteIds): array
    {
        $yearStart = now()->copy()->startOfYear()->startOfDay();
        $yearEnd = now()->copy()->endOfYear()->endOfDay();

        $points = [];
        $cursor = $yearStart->copy();
        for ($i = 0; $i < 12; $i++) {
            $mStart = $cursor->copy()->startOfMonth()->startOfDay();
            $mEnd = $cursor->copy()->endOfMonth()->endOfDay();

            $monthBase = WorkOrder::query()->departmentVisibleTo()
                ->whereIn('site_id', $siteIds)
                ->whereBetween('created_at', [$mStart, $mEnd]);

            $total = (clone $monthBase)->count();
            $completed = (clone $monthBase)->where('status', WorkOrderStatusEnum::CLOSED)->count();

            $points[] = [
                'month' => $cursor->format('Y-m'),
                'total' => (int) $total,
                'completed' => (int) $completed,
            ];

            $cursor->addMonth();
        }

        return [$points, $yearStart, $yearEnd];
    }

    /**
     * @return array<int, array{
     *   site_id:int,
     *   site_name:array,
     *   total:int,
     *   completion_rate_percent:int,
     *   sla_compliance_percent:int
     * }>
     */
    private function sitePerformance(array $siteIds, Carbon $start, Carbon $end): array
    {
        $rows = WorkOrder::query()->departmentVisibleTo()
            ->selectRaw('site_id, COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed_count', [WorkOrderStatusEnum::CLOSED])
            ->whereIn('site_id', $siteIds)
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('site_id')
            ->orderByDesc('total')
            ->get();

        $slaRows = WorkOrder::query()->departmentVisibleTo()
            ->selectRaw('site_id, COUNT(*) as completed_total')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL THEN 1 ELSE 0 END) as sla_total')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL AND completed_at <= target_resolution_at THEN 1 ELSE 0 END) as sla_ok')
            ->whereIn('site_id', $siteIds)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$start, $end])
            ->groupBy('site_id')
            ->get()
            ->keyBy('site_id');

        $sites = Site::query()
            ->whereIn('id', $rows->pluck('site_id')->all())
            ->get(['id', 'name'])
            ->keyBy('id');

        return $rows->map(function ($r) use ($sites, $slaRows) {
            $siteId = (int) $r->site_id;
            $total = (int) $r->total;
            $completed = (int) ($r->completed_count ?? 0);

            $completionRate = $total > 0 ? (int) round(100 * $completed / $total) : 0;

            $sla = $slaRows->get($siteId);
            $slaTotal = (int) ($sla->sla_total ?? 0);
            $slaOk = (int) ($sla->sla_ok ?? 0);
            $slaPercent = $slaTotal > 0 ? (int) round(100 * $slaOk / $slaTotal) : 0;

            $site = $sites->get($siteId);
            $name = $site ? $site->getTranslations('name') : ['en' => (string) $siteId, 'ar' => (string) $siteId];

            return [
                'site_id' => $siteId,
                'site_name' => $name,
                'total' => $total,
                'completion_rate_percent' => $completionRate,
                'sla_compliance_percent' => $slaPercent,
                'no_sla_count' => (int) ($sla->completed_total ?? 0) - $slaTotal,
            ];
        })->values()->all();
    }
}
