<?php

namespace App\Http\Controllers\Mobile\Reports;

use App\Enums\AssetStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\MobileDashboardScope;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MobileReportsController extends Controller
{
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return $this->showMessage('Unauthenticated.', 401);
        }

        [$start, $end] = $this->resolveDateRange($request);

        $filters = [
            'applied' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
        ];

        $siteIds = $this->tryResolveSiteIds($user);

        $payload = array_merge($this->reportListMetadata(), [
            'filters' => $filters,
            'monthly_operations' => $siteIds === null
                ? $this->emptyMonthlyOperationsPayload()
                : $this->buildMonthlyOperationsPayload($siteIds, $start, $end),
            'asset_performance' => $siteIds === null
                ? $this->emptyAssetPerformancePayload()
                : $this->buildAssetPerformancePayload($siteIds, $start, $end),
            'team_productivity' => $siteIds === null
                ? $this->emptyTeamProductivityPayload()
                : $this->buildTeamProductivityPayload($siteIds, $start, $end),
            'cost_analysis' => $this->buildCostAnalysisPayload(),
        ]);

        return $this->responseWithData($payload);
    }

    /**
     * @return array{generate_report: array, recent_reports: array}
     */
    private function reportListMetadata(): array
    {
        return [
            'generate_report' => [
                [
                    'key' => 'monthly_operations',
                    'title' => ['en' => 'Monthly Operations Report', 'ar' => 'Monthly Operations Report'],
                    'subtitle' => ['en' => 'All tasks and maintenance activities', 'ar' => 'All tasks and maintenance activities'],
                ],
                [
                    'key' => 'asset_performance',
                    'title' => ['en' => 'Asset Performance Report', 'ar' => 'Asset Performance Report'],
                    'subtitle' => ['en' => 'Equipment status and uptime', 'ar' => 'Equipment status and uptime'],
                ],
                [
                    'key' => 'team_productivity',
                    'title' => ['en' => 'Team Productivity Report', 'ar' => 'Team Productivity Report'],
                    'subtitle' => ['en' => 'Technician performance metrics', 'ar' => 'Technician performance metrics'],
                ],
                [
                    'key' => 'cost_analysis',
                    'title' => ['en' => 'Cost Analysis Report', 'ar' => 'Cost Analysis Report'],
                    'subtitle' => ['en' => 'Maintenance costs breakdown', 'ar' => 'Maintenance costs breakdown'],
                ],
            ],
            'recent_reports' => [
                [
                    'key' => 'monthly_operations',
                    'title' => ['en' => 'Operations Report - April 2025', 'ar' => 'Operations Report - April 2025'],
                    'period_label' => ['en' => '2025-05-01 · Monthly', 'ar' => '2025-05-01 · Monthly'],
                    'generated_at' => '2025-05-01',
                ],
                [
                    'key' => 'asset_performance',
                    'title' => ['en' => 'Asset Performance Q1 2025', 'ar' => 'Asset Performance Q1 2025'],
                    'period_label' => ['en' => '2025-04-13 · Quarterly', 'ar' => '2025-04-13 · Quarterly'],
                    'generated_at' => '2025-04-13',
                ],
                [
                    'key' => 'team_productivity',
                    'title' => ['en' => 'Team Productivity - March', 'ar' => 'Team Productivity - March'],
                    'period_label' => ['en' => '2025-03-01 · Monthly', 'ar' => '2025-03-01 · Monthly'],
                    'generated_at' => '2025-03-01',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyMonthlyOperationsPayload(): array
    {
        return [
            'operations_overview' => [
                'total_orders' => 0,
                'completed' => 0,
                'in_progress' => 0,
                'pending_review' => 0,
            ],
            'monthly_trends' => [],
            'site_performance' => [],
        ];
    }

    /**
     * @param  array<int>  $siteIds
     * @return array<string, mixed>
     */
    private function buildMonthlyOperationsPayload(array $siteIds, Carbon $start, Carbon $end): array
    {
        $base = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->whereBetween('created_at', [$start, $end]);

        $ops = [
            'total_orders' => (clone $base)->count(),
            'completed' => (clone $base)->where('status', WorkOrderStatusEnum::CLOSED)->count(),
            'in_progress' => (clone $base)->where('status', WorkOrderStatusEnum::IN_PROGRESS)->count(),
            'pending_review' => (clone $base)->where('status', WorkOrderStatusEnum::PENDING_REVIEW)->count(),
        ];

        return [
            'operations_overview' => $ops,
            'monthly_trends' => $this->monthlyBuckets($siteIds, $start, $end),
            'site_performance' => $this->sitePerformance($siteIds, $start, $end),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyAssetPerformancePayload(): array
    {
        return [
            'assets_overview' => [
                'total_assets' => 0,
                'operational' => 0,
                'under_maintenance' => 0,
                'offline' => 0,
                'critical' => 0,
            ],
            'top_problem_assets' => [],
        ];
    }

    /**
     * @param  array<int>  $siteIds
     * @return array<string, mixed>
     */
    private function buildAssetPerformancePayload(array $siteIds, Carbon $start, Carbon $end): array
    {
        $assetsBase = Asset::query()->whereIn('site_id', $siteIds);

        $overview = [
            'total_assets' => (clone $assetsBase)->count(),
            'operational' => (clone $assetsBase)->where('status', AssetStatusEnum::OPERATIONAL)->count(),
            'under_maintenance' => (clone $assetsBase)->where('status', AssetStatusEnum::UNDER_MAINTENANCE)->count(),
            'offline' => (clone $assetsBase)->where('status', AssetStatusEnum::OFFLINE)->count(),
            'critical' => (clone $assetsBase)->where('status', AssetStatusEnum::CRITICAL)->count(),
        ];

        $top = WorkOrder::query()->departmentVisibleTo()
            ->selectRaw('asset_id, COUNT(*) as total')
            ->whereIn('site_id', $siteIds)
            ->whereNotNull('asset_id')
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('asset_id')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $assets = Asset::query()
            ->whereIn('id', $top->pluck('asset_id')->all())
            ->get(['id', 'name', 'serial_number', 'site_id'])
            ->keyBy('id');

        $sites = Site::query()->whereIn('id', $assets->pluck('site_id')->unique()->all())->get(['id', 'name'])->keyBy('id');

        $topPayload = $top->map(function ($r) use ($assets, $sites) {
            $asset = $assets->get((int) $r->asset_id);
            $site = $asset ? $sites->get((int) $asset->site_id) : null;

            return [
                'asset_id' => (int) $r->asset_id,
                'serial_number' => $asset?->serial_number,
                'asset_name' => $asset ? $asset->getTranslations('name') : null,
                'site_id' => $asset?->site_id,
                'site_name' => $site ? $site->getTranslations('name') : null,
                'work_orders_count' => (int) $r->total,
            ];
        })->values()->all();

        return [
            'assets_overview' => $overview,
            'top_problem_assets' => $topPayload,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyTeamProductivityPayload(): array
    {
        return [
            'team_overview' => [
                'total_technicians' => 0,
                'completed_count' => 0,
                'avg_resolution_minutes' => 0,
            ],
            'technicians' => [],
        ];
    }

    /**
     * @param  array<int>  $siteIds
     * @return array<string, mixed>
     */
    private function buildTeamProductivityPayload(array $siteIds, Carbon $start, Carbon $end): array
    {
        $technicians = User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', UserRoleEnum::TECHNICIAN))
            ->whereHas('assignedSites', fn ($q) => $q->whereIn('sites.id', $siteIds))
            ->get(['id', 'first_name', 'middle_name', 'last_name']);

        $techIds = $technicians->pluck('id')->all();

        $completed = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->whereIn('assigned_to', $techIds)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$start, $end]);

        $completedCount = (clone $completed)->count();

        $avgMinutes = (clone $completed)
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, completed_at)) as avg_minutes')
            ->value('avg_minutes');
        $avgMinutes = $avgMinutes !== null ? (int) round((float) $avgMinutes) : 0;

        $byTech = (clone $completed)
            ->selectRaw('assigned_to as technician_id, COUNT(*) as completed_count')
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, completed_at)) as avg_resolution_minutes')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL AND completed_at <= target_resolution_at THEN 1 ELSE 0 END) as sla_ok')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL THEN 1 ELSE 0 END) as sla_measured')
            ->groupBy('assigned_to')
            ->get()
            ->keyBy('technician_id');

        $techPayload = $technicians->map(function (User $t) use ($byTech) {
            $row = $byTech->get($t->id);
            $completed = (int) ($row->completed_count ?? 0);
            $avg = $row?->avg_resolution_minutes !== null ? (int) round((float) $row->avg_resolution_minutes) : 0;
            $slaOk = (int) ($row->sla_ok ?? 0);
            $slaMeasured = (int) ($row->sla_measured ?? 0);
            $slaPct = $slaMeasured > 0 ? (int) round(100 * $slaOk / $slaMeasured) : 0;

            return [
                'user_id' => (int) $t->id,
                'full_name' => $t->full_name,
                'completed_count' => $completed,
                'avg_resolution_minutes' => $avg,
                'sla_compliance_percent' => $slaPct,
                'no_sla_count' => $completed - $slaMeasured,
            ];
        })->sortByDesc('completed_count')->values()->all();

        return [
            'team_overview' => [
                'total_technicians' => $technicians->count(),
                'completed_count' => $completedCount,
                'avg_resolution_minutes' => $avgMinutes,
            ],
            'technicians' => $techPayload,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCostAnalysisPayload(): array
    {
        return [
            'note' => 'Cost tracking is not configured yet in this backend.',
            'totals' => [
                'total_cost' => 0,
                'spare_parts_cost' => 0,
                'labor_cost' => 0,
                'other_cost' => 0,
            ],
            'by_site' => [],
            'by_month' => [],
        ];
    }

    /**
     * @return array<int>|null
     */
    private function tryResolveSiteIds(User $user): ?array
    {
        $scope = MobileDashboardScope::resolve($user);
        $siteIds = $scope['site_ids'];

        return $siteIds === [] ? null : $siteIds;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveDateRange(Request $request): array
    {
        $hasStart = $request->filled('start_date');
        $hasEnd = $request->filled('end_date');

        if ($hasStart !== $hasEnd) {
            abort(422, 'Provide both start_date and end_date, or neither.');
        }

        if ($hasStart) {
            $request->validate([
                'start_date' => ['required', 'date'],
                'end_date' => ['required', 'date'],
            ]);

            $start = Carbon::parse((string) $request->input('start_date'))->startOfDay();
            $end = Carbon::parse((string) $request->input('end_date'))->endOfDay();

            if ($start->gt($end)) {
                abort(422, 'start_date must be before or equal to end_date.');
            }

            return [$start, $end];
        }

        $end = now()->copy()->endOfDay();
        $start = now()->copy()->subDays(30)->startOfDay();

        return [$start, $end];
    }

    /**
     * @return array<int, array{month: string, total: int, completed: int}>
     */
    private function monthlyBuckets(array $siteIds, Carbon $start, Carbon $end): array
    {
        $cursor = $start->copy()->startOfMonth();
        $endMonth = $end->copy()->startOfMonth();

        $points = [];
        while ($cursor->lte($endMonth)) {
            $mStart = $cursor->copy()->startOfMonth()->startOfDay();
            $mEnd = $cursor->copy()->endOfMonth()->endOfDay();

            $base = WorkOrder::query()->departmentVisibleTo()
                ->whereIn('site_id', $siteIds)
                ->whereBetween('created_at', [$mStart, $mEnd]);

            $total = (clone $base)->count();
            $completed = (clone $base)->where('status', WorkOrderStatusEnum::CLOSED)->count();

            $points[] = [
                'month' => $cursor->format('Y-m'),
                'total' => (int) $total,
                'completed' => (int) $completed,
            ];

            $cursor->addMonth();
        }

        return $points;
    }

    /**
     * @return array<int, array{site_id:int, site_name:array, total:int, completion_rate_percent:int, sla_compliance_percent:int}>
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
