<?php

namespace App\Http\Controllers\Dashboard\Reports;

use App\Enums\PermissionEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\DashboardDateRange;
use App\Support\HomeDashboardScope;
use App\Support\UserCompanies;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class AnalyticsController extends Controller
{
    public const CACHE_SECONDS = 300;

    public function __construct()
    {
        $this->middleware('permission:'.PermissionEnum::ANALYTICS_VIEW);
    }

    public function __invoke(Request $request)
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            return $this->showMessage('Unauthenticated.', 401);
        }

        // P1-39 (PERF-06): the same user asking for the same filters within five minutes gets
        // the stored answer instead of a fresh run of every chart query.
        $cacheKey = 'analytics:v1:'.$user->id.':'.sha1((string) json_encode(self::sortedQuery($request->query())));

        return $this->responseWithData(
            Cache::remember($cacheKey, self::CACHE_SECONDS, fn () => $this->payload($request, $user))
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private static function sortedQuery(array $query): array
    {
        ksort($query);

        return array_map(fn ($v) => is_array($v) ? self::sortedQuery($v) : $v, $query);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request, User $user): array
    {
        $scope = HomeDashboardScope::resolve($request, $user);
        $siteIds = $scope['site_ids'];
        $departmentIds = $this->resolveDepartmentIds($request);
        $workOrderTypes = $this->resolveWorkOrderTypes($request);

        // Same date rules as home dashboard: default = current month (day 1 → end of month).
        $dateRange = DashboardDateRange::resolve($request);
        $start = $dateRange['start'];
        $end = $dateRange['end'];

        $availableDepartments = $this->availableDepartmentsPayload($user);
        $availableWorkOrderTypes = $this->availableWorkOrderTypesPayload();

        if ($siteIds === []) {
            return [
                'permissions' => $this->permissionsPayload($user),
                'filters' => [
                    'available_companies' => $user->isSuperAdmin()
                        ? Company::query()->select(['id', 'name'])->orderBy('name')->get()
                        : [],
                    'available_sites' => [],
                    'available_departments' => $availableDepartments,
                    'available_work_order_types' => $availableWorkOrderTypes,
                    'applied' => [
                        'company_id' => $scope['company_id'],
                        'site_id' => $scope['site_id'],
                        'department_id' => count($departmentIds) === 1 ? $departmentIds[0] : null,
                        'department_ids' => $departmentIds,
                        'work_order_type' => count($workOrderTypes) === 1 ? $workOrderTypes[0] : null,
                        'work_order_types' => $workOrderTypes,
                        'date_preset' => $dateRange['preset'],
                        'start_date' => $start->toDateString(),
                        'end_date' => $end->toDateString(),
                        'custom_override' => $dateRange['custom_override'],
                    ],
                ],
                'kpis' => [
                    'total_requests' => 0,
                    'completion_rate' => 0,
                    'avg_response_time_minutes' => 0,
                    'sla_compliance_percent' => 0,
                ],
                'monthly_performance_trends' => [],
                'site_comparison' => [],
                'priority_distribution' => [],
                'resolution_time_distribution' => [],
                'service_type_performance' => [],
                'department_performance' => [],
                'top_technician_performance' => [],
            ];
        }

        $base = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds);
        $this->applyAnalyticsFilters($base, $departmentIds, $workOrderTypes);

        $createdInPeriod = (clone $base)->whereBetween('created_at', [$start, $end]);
        $completedInPeriod = (clone $base)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$start, $end]);

        $totalRequests = (clone $createdInPeriod)->count();

        // P1-39 (PERF-06): one query for every completed-order KPI.
        $completedStats = (clone $completedInPeriod)->toBase()
            ->selectRaw('COUNT(*) as completed_count')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL THEN 1 ELSE 0 END) as sla_total')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL AND completed_at <= target_resolution_at THEN 1 ELSE 0 END) as sla_compliant')
            ->first();
        $completedCount = (int) ($completedStats->completed_count ?? 0);
        $completionRate = $totalRequests > 0 ? (int) round(($completedCount / $totalRequests) * 100) : 0;

        $avgResponseMinutes = (clone $createdInPeriod)
            ->whereNotNull('responded_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, responded_at)) as avg_minutes')
            ->value('avg_minutes');
        $avgResponseMinutes = $avgResponseMinutes !== null ? (int) round((float) $avgResponseMinutes) : 0;

        // P1-29 (INT-10): work with no SLA is not "on time"; it is counted apart as no_sla_count.
        $slaTotal = (int) ($completedStats->sla_total ?? 0);
        $slaCompliant = (int) ($completedStats->sla_compliant ?? 0);
        $slaCompliancePercent = $slaTotal > 0 ? (int) round(($slaCompliant / $slaTotal) * 100) : 0;
        $noSlaCount = $completedCount - $slaTotal;

        $trends = $this->monthlyTrends($siteIds, $departmentIds, $workOrderTypes, $start, $end);

        $siteComparison = $this->siteComparison($siteIds, $departmentIds, $workOrderTypes, $start, $end);
        $priorityDistribution = $this->priorityDistribution($siteIds, $departmentIds, $workOrderTypes, $start, $end);
        $resolutionTimeDistribution = $this->resolutionTimeDistribution($siteIds, $departmentIds, $workOrderTypes, $start, $end);
        $serviceTypePerformance = $this->serviceTypePerformance($siteIds, $departmentIds, $workOrderTypes, $start, $end);
        $departmentPerformance = $this->departmentPerformance($siteIds, $departmentIds, $workOrderTypes, $start, $end);
        $topTechnicianPerformance = $this->topTechnicianPerformance($siteIds, $departmentIds, $workOrderTypes, $start, $end);

        $availableCompanies = $user->isSuperAdmin()
            ? Company::query()->select(['id', 'name'])->orderBy('name')->get()
            : [];

        $availableSites = $this->availableSitesPayload($user, $siteIds, $scope);

        return [
            'permissions' => $this->permissionsPayload($user),
            'filters' => [
                'available_companies' => $availableCompanies,
                'available_sites' => $availableSites,
                'available_departments' => $availableDepartments,
                'available_work_order_types' => $availableWorkOrderTypes,
                'applied' => [
                    'company_id' => $scope['company_id'],
                    'site_id' => $scope['site_id'],
                    'department_id' => count($departmentIds) === 1 ? $departmentIds[0] : null,
                    'department_ids' => $departmentIds,
                    'work_order_type' => count($workOrderTypes) === 1 ? $workOrderTypes[0] : null,
                    'work_order_types' => $workOrderTypes,
                    'date_preset' => $dateRange['preset'],
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'custom_override' => $dateRange['custom_override'],
                ],
            ],
            'kpis' => [
                'total_requests' => $totalRequests,
                'completion_rate' => $completionRate,
                'avg_response_time_minutes' => $avgResponseMinutes,
                'sla_compliance_percent' => $slaCompliancePercent,
                'no_sla_count' => $noSlaCount,
            ],
            'monthly_performance_trends' => $trends,
            'site_comparison' => $siteComparison,
            'priority_distribution' => $priorityDistribution,
            'resolution_time_distribution' => $resolutionTimeDistribution,
            'service_type_performance' => $serviceTypePerformance,
            'department_performance' => $departmentPerformance,
            'top_technician_performance' => $topTechnicianPerformance,
        ];
    }

    private function departmentExistsRule(?User $user): \Illuminate\Validation\Rules\Exists
    {
        $companyIds = UserCompanies::of($user);
        $rule = Rule::exists('departments', 'id');

        return $companyIds === null ? $rule : $rule->whereIn('company_id', $companyIds === [] ? [0] : $companyIds);
    }

    /**
     * @return array<int>
     */
    private function resolveDepartmentIds(Request $request): array
    {
        $ids = [];
        // P1-30 (D2): only departments of the user's companies.
        $departmentExists = $this->departmentExistsRule($request->user());

        if ($request->filled('department_ids')) {
            $request->validate([
                'department_ids' => ['array'],
                'department_ids.*' => ['integer', $departmentExists],
            ]);
            $ids = array_merge($ids, array_map('intval', (array) $request->input('department_ids', [])));
        }

        if ($request->filled('department_id')) {
            $request->validate([
                'department_id' => ['integer', $departmentExists],
            ]);
            $ids[] = (int) $request->input('department_id');
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * @param  Builder<\App\Models\WorkOrder>  $query
     * @param  array<int>  $departmentIds
     * @param  array<int>  $workOrderTypes
     * @return Builder<\App\Models\WorkOrder>
     */
    private function applyAnalyticsFilters(Builder $query, array $departmentIds, array $workOrderTypes): Builder
    {
        if ($departmentIds !== []) {
            $query->whereIn('department_id', $departmentIds);
        }

        if ($workOrderTypes !== []) {
            $query->whereIn('work_order_type', $workOrderTypes);
        }

        return $query;
    }

    /**
     * @return array<int>
     */
    private function resolveWorkOrderTypes(Request $request): array
    {
        $allowed = WorkOrderTypeEnum::all();
        $types = [];

        if ($request->filled('work_order_types')) {
            $request->validate([
                'work_order_types' => ['array'],
                'work_order_types.*' => ['integer', Rule::in($allowed)],
            ]);
            $types = array_merge($types, array_map('intval', (array) $request->input('work_order_types', [])));
        }

        if ($request->filled('work_order_type')) {
            $raw = $request->input('work_order_type');

            if (is_string($raw) && ! is_numeric($raw)) {
                $key = strtolower(trim($raw));
                $mapped = match ($key) {
                    'ppm' => [WorkOrderTypeEnum::PPM],
                    'corrective', 'correctives', 'cm' => [WorkOrderTypeEnum::CORRECTIVE],
                    'both', 'all' => [],
                    default => null,
                };

                if ($mapped === null) {
                    abort(422, 'Invalid work_order_type. Use ppm, corrective, both, or 1/2.');
                }

                if ($key === 'both' || $key === 'all') {
                    return [];
                }

                $types = array_merge($types, $mapped);
            } else {
                $request->validate([
                    'work_order_type' => ['integer', Rule::in($allowed)],
                ]);
                $types[] = (int) $raw;
            }
        }

        $types = array_values(array_unique(array_filter($types)));

        // Selecting every type is the same as "both".
        if ($types !== [] && count(array_diff($allowed, $types)) === 0) {
            return [];
        }

        return $types;
    }

    /**
     * @return list<array{id: int, key: string, label: string}>
     */
    private function availableWorkOrderTypesPayload(): array
    {
        return [
            ['id' => WorkOrderTypeEnum::PPM, 'key' => 'ppm', 'label' => 'PPM'],
            ['id' => WorkOrderTypeEnum::CORRECTIVE, 'key' => 'corrective', 'label' => 'Corrective'],
        ];
    }

    /**
     * @return list<array{id: int, name: array, active: bool}>
     */
    private function availableDepartmentsPayload(?User $user): array
    {
        $companyIds = UserCompanies::of($user);

        return Department::query()
            ->when($companyIds !== null, fn ($query) => $query->whereIn('company_id', $companyIds))
            ->where('active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'active'])
            ->map(fn (Department $department) => [
                'id' => $department->id,
                'name' => $department->getTranslations('name'),
                'active' => (bool) $department->active,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array<int>  $departmentIds
     * @return array<int, array{month: string, ppm_count: int, cm_count: int, completed_count: int}>
     */
    private function monthlyTrends(array $siteIds, array $departmentIds, array $workOrderTypes, Carbon $start, Carbon $end): array
    {
        $rangeStart = $start->copy()->startOfMonth()->startOfDay();
        $rangeEnd = $end->copy()->endOfMonth()->endOfDay();

        // P1-39 (PERF-06): two grouped queries for the whole range instead of three per month.
        $createdQuery = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->whereBetween('created_at', [$rangeStart, $rangeEnd]);
        $this->applyAnalyticsFilters($createdQuery, $departmentIds, $workOrderTypes);
        $created = $createdQuery
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym")
            ->selectRaw('SUM(CASE WHEN work_order_type = ? THEN 1 ELSE 0 END) as ppm_count', [WorkOrderTypeEnum::PPM])
            ->selectRaw('SUM(CASE WHEN work_order_type = ? THEN 1 ELSE 0 END) as cm_count', [WorkOrderTypeEnum::CORRECTIVE])
            ->groupBy('ym')
            ->get()
            ->keyBy('ym');

        $completedQuery = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$rangeStart, $rangeEnd]);
        $this->applyAnalyticsFilters($completedQuery, $departmentIds, $workOrderTypes);
        $completed = $completedQuery
            ->selectRaw("DATE_FORMAT(completed_at, '%Y-%m') as ym, COUNT(*) as completed_count")
            ->groupBy('ym')
            ->pluck('completed_count', 'ym');

        $points = [];
        $cursor = $rangeStart->copy();
        while ($cursor->lte($rangeEnd)) {
            $ym = $cursor->format('Y-m');
            $row = $created->get($ym);
            $points[] = [
                'month' => $ym,
                'ppm_count' => (int) ($row->ppm_count ?? 0),
                'cm_count' => (int) ($row->cm_count ?? 0),
                'completed_count' => (int) ($completed[$ym] ?? 0),
            ];

            $cursor->addMonthNoOverflow();
        }

        return $points;
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array<int>  $departmentIds
     * @return list<array{site_id: int, site_name: array, total_requests: int, completed_count: int}>
     */
    private function siteComparison(array $siteIds, array $departmentIds, array $workOrderTypes, Carbon $start, Carbon $end): array
    {
        $query = WorkOrder::query()->departmentVisibleTo()
            ->selectRaw('site_id, COUNT(*) as total_requests')
            ->selectRaw('SUM(CASE WHEN completed_at IS NOT NULL AND completed_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as completed_count', [
                $start->toDateTimeString(),
                $end->toDateTimeString(),
            ])
            ->whereIn('site_id', $siteIds)
            ->whereBetween('created_at', [$start, $end]);
        $this->applyAnalyticsFilters($query, $departmentIds, $workOrderTypes);

        $rows = $query
            ->groupBy('site_id')
            ->orderByDesc('total_requests')
            ->limit(10)
            ->get();

        $names = Site::query()
            ->whereIn('id', $rows->pluck('site_id')->all())
            ->get(['id', 'name'])
            ->keyBy('id');

        return $rows->map(function ($r) use ($names) {
            /** @var Site|null $site */
            $site = $names->get((int) $r->site_id);

            return [
                'site_id' => (int) $r->site_id,
                'site_name' => $site ? $site->getTranslations('name') : ['en' => (string) $r->site_id, 'ar' => (string) $r->site_id],
                'total_requests' => (int) $r->total_requests,
                'completed_count' => (int) $r->completed_count,
            ];
        })->values()->all();
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array<int>  $departmentIds
     * @return list<array{priority: int, label: string, percent: int, count: int}>
     */
    private function priorityDistribution(array $siteIds, array $departmentIds, array $workOrderTypes, Carbon $start, Carbon $end): array
    {
        $totalQuery = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->whereBetween('created_at', [$start, $end]);
        $this->applyAnalyticsFilters($totalQuery, $departmentIds, $workOrderTypes);
        $total = $totalQuery->count();

        if ($total === 0) {
            return collect(WorkOrderPriorityEnum::labels())->map(fn ($label, $priority) => [
                'priority' => (int) $priority,
                'label' => (string) $label,
                'percent' => 0,
                'count' => 0,
            ])->values()->all();
        }

        $countsQuery = WorkOrder::query()->departmentVisibleTo()
            ->selectRaw('priority, COUNT(*) as c')
            ->whereIn('site_id', $siteIds)
            ->whereBetween('created_at', [$start, $end]);
        $this->applyAnalyticsFilters($countsQuery, $departmentIds, $workOrderTypes);
        $counts = $countsQuery
            ->groupBy('priority')
            ->pluck('c', 'priority')
            ->toArray();

        $labels = WorkOrderPriorityEnum::labels();

        $out = [];
        foreach ($labels as $priority => $label) {
            $c = (int) ($counts[$priority] ?? 0);
            $out[] = [
                'priority' => (int) $priority,
                'label' => (string) $label,
                'percent' => (int) round(100 * $c / $total),
                'count' => $c,
            ];
        }

        return $out;
    }

    /**
     * Histogram of resolution time (created_at -> completed_at) in minutes.
     *
     * @param  array<int>  $siteIds
     * @param  array<int>  $departmentIds
     * @return list<array{bucket: string, from_minutes: int, to_minutes: int|null, count: int}>
     */
    private function resolutionTimeDistribution(array $siteIds, array $departmentIds, array $workOrderTypes, Carbon $start, Carbon $end): array
    {
        // Buckets: 0-60, 61-360, 361-720, 721-1440, 1441-4320, 4321+ (minutes)
        $buckets = [
            ['bucket' => '0-1h', 'from' => 0, 'to' => 60],
            ['bucket' => '1-6h', 'from' => 61, 'to' => 360],
            ['bucket' => '6-12h', 'from' => 361, 'to' => 720],
            ['bucket' => '12-24h', 'from' => 721, 'to' => 1440],
            ['bucket' => '1-3d', 'from' => 1441, 'to' => 4320],
            ['bucket' => '3d+', 'from' => 4321, 'to' => null],
        ];

        // P1-39 (PERF-06): counted in SQL, one row back, instead of loading every completed order.
        $rowsQuery = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$start, $end]);
        $this->applyAnalyticsFilters($rowsQuery, $departmentIds, $workOrderTypes);
        $diff = 'TIMESTAMPDIFF(MINUTE, created_at, completed_at)';
        foreach ($buckets as $i => $b) {
            $condition = $b['to'] === null
                ? "{$diff} >= {$b['from']}"
                : "{$diff} BETWEEN {$b['from']} AND {$b['to']}";
            $rowsQuery->selectRaw("SUM(CASE WHEN {$condition} THEN 1 ELSE 0 END) as bucket_{$i}");
        }
        $row = $rowsQuery->toBase()->first();

        $counts = [];
        foreach ($buckets as $i => $b) {
            $counts[$i] = (int) ($row->{"bucket_{$i}"} ?? 0);
        }

        $out = [];
        foreach ($buckets as $i => $b) {
            $out[] = [
                'bucket' => $b['bucket'],
                'from_minutes' => $b['from'],
                'to_minutes' => $b['to'],
                'count' => $counts[$i],
            ];
        }

        return $out;
    }

    /**
     * P1-31 (D1): kept for app versions already installed. New requests have no service type,
     * so this only counts older ones; department_performance is the current view.
     *
     * @return list<array{service_type: int, label: string, total_requests: int, completed_count: int, avg_resolution_minutes: int, sla_compliance_percent: int}>
     */
    private function serviceTypePerformance(array $siteIds, array $departmentIds, array $workOrderTypes, Carbon $start, Carbon $end): array
    {
        $by = $this->performanceBy('service_type', $siteIds, $departmentIds, $workOrderTypes, $start, $end);

        $out = [];
        foreach (ServiceTypeEnum::labels() as $type => $label) {
            $out[] = ['service_type' => (int) $type, 'label' => (string) $label] + $this->performanceRow($by, $type);
        }

        usort($out, fn ($a, $b) => $b['total_requests'] <=> $a['total_requests']);

        return $out;
    }

    /**
     * P1-31 (D1): the same figures grouped by department.
     *
     * @return list<array{department_id: int, label: string, name: array<string, string>, total_requests: int, completed_count: int, avg_resolution_minutes: int, sla_compliance_percent: int}>
     */
    private function departmentPerformance(array $siteIds, array $departmentIds, array $workOrderTypes, Carbon $start, Carbon $end): array
    {
        $by = $this->performanceBy('department_id', $siteIds, $departmentIds, $workOrderTypes, $start, $end);

        $ids = array_keys($by['total'] + $by['completed']);
        $departments = Department::withTrashed()->whereIn('id', $ids)->get(['id', 'name'])->keyBy('id');

        $out = [];
        foreach ($ids as $id) {
            if ($id === '' || $id === null) {
                continue;
            }
            $department = $departments->get((int) $id);
            $out[] = [
                'department_id' => (int) $id,
                'label' => $department ? (string) $department->name : '',
                'name' => $department ? $department->getTranslations('name') : [],
            ] + $this->performanceRow($by, $id);
        }

        usort($out, fn ($a, $b) => $b['total_requests'] <=> $a['total_requests']);

        return $out;
    }

    /**
     * Counts per value of $column: created, completed, average resolution minutes, completed
     * with an SLA, and completed within the SLA.
     *
     * @return array{total: array, completed: array, avg: array, sla_total: array, sla_ok: array}
     */
    private function performanceBy(string $column, array $siteIds, array $departmentIds, array $workOrderTypes, Carbon $start, Carbon $end): array
    {
        $created = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->whereBetween('created_at', [$start, $end]);
        $this->applyAnalyticsFilters($created, $departmentIds, $workOrderTypes);

        $completedQuery = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$start, $end]);
        $this->applyAnalyticsFilters($completedQuery, $departmentIds, $workOrderTypes);

        $count = fn ($query) => (clone $query)
            ->selectRaw("{$column}, COUNT(*) as c")
            ->groupBy($column)
            ->pluck('c', $column)
            ->toArray();

        $slaOkQuery = (clone $completedQuery)
            ->whereNotNull('target_resolution_at')
            ->whereColumn('completed_at', '<=', 'target_resolution_at');

        return [
            'total' => $count($created),
            'completed' => $count($completedQuery),
            'avg' => (clone $completedQuery)
                ->selectRaw("{$column}, AVG(TIMESTAMPDIFF(MINUTE, created_at, completed_at)) as avg_minutes")
                ->groupBy($column)
                ->pluck('avg_minutes', $column)
                ->toArray(),
            // P1-29 (INT-10): only work with an SLA counts towards compliance.
            'sla_total' => $count((clone $completedQuery)->whereNotNull('target_resolution_at')),
            'sla_ok' => $count($slaOkQuery),
        ];
    }

    /**
     * @param  array{total: array, completed: array, avg: array, sla_total: array, sla_ok: array}  $by
     * @return array{total_requests: int, completed_count: int, avg_resolution_minutes: int, sla_compliance_percent: int}
     */
    private function performanceRow(array $by, int|string $key): array
    {
        $avg = $by['avg'][$key] ?? null;
        $slaTotal = (int) ($by['sla_total'][$key] ?? 0);
        $slaOk = (int) ($by['sla_ok'][$key] ?? 0);

        return [
            'total_requests' => (int) ($by['total'][$key] ?? 0),
            'completed_count' => (int) ($by['completed'][$key] ?? 0),
            'avg_resolution_minutes' => $avg !== null ? (int) round((float) $avg) : 0,
            'sla_compliance_percent' => $slaTotal > 0 ? (int) round(100 * $slaOk / $slaTotal) : 0,
        ];
    }

    /**
     * @param  array<int>  $siteIds
     * @param  array<int>  $departmentIds
     * @return list<array{technician_id: int, full_name: string, completed_count: int, avg_resolution_minutes: int, sla_compliance_percent: int}>
     */
    private function topTechnicianPerformance(array $siteIds, array $departmentIds, array $workOrderTypes, Carbon $start, Carbon $end): array
    {
        $query = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->whereNotNull('assigned_to')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$start, $end])
            ->selectRaw('assigned_to as technician_id, COUNT(*) as completed_count')
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, completed_at)) as avg_minutes')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL AND completed_at <= target_resolution_at THEN 1 ELSE 0 END) as sla_ok')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL THEN 1 ELSE 0 END) as sla_measured');
        $this->applyAnalyticsFilters($query, $departmentIds, $workOrderTypes);

        $rows = $query
            ->groupBy('assigned_to')
            ->orderByDesc('completed_count')
            ->limit(10)
            ->get();

        $users = User::query()
            ->whereIn('id', $rows->pluck('technician_id')->all())
            ->get(['id', 'first_name', 'middle_name', 'last_name'])
            ->keyBy('id');

        return $rows->map(function ($r) use ($users) {
            $uid = (int) $r->technician_id;
            $u = $users->get($uid);
            $name = $u ? trim(implode(' ', array_filter([$u->first_name, $u->middle_name, $u->last_name]))) : (string) $uid;
            $completed = (int) $r->completed_count;
            $avg = $r->avg_minutes !== null ? (int) round((float) $r->avg_minutes) : 0;
            $slaOk = (int) ($r->sla_ok ?? 0);
            $slaMeasured = (int) ($r->sla_measured ?? 0);
            $slaPct = $slaMeasured > 0 ? (int) round(100 * $slaOk / $slaMeasured) : 0;

            return [
                'technician_id' => $uid,
                'full_name' => $name,
                'completed_count' => $completed,
                'avg_resolution_minutes' => $avg,
                'sla_compliance_percent' => $slaPct,
            ];
        })->values()->all();
    }

    /**
     * @return array{can_view: bool, can_filter_company: bool, can_filter_site: bool}
     */
    private function permissionsPayload(User $user): array
    {
        return [
            'can_view' => $user->can(PermissionEnum::ANALYTICS_VIEW),
            'can_filter_company' => $user->can(PermissionEnum::ANALYTICS_FILTER_COMPANY),
            'can_filter_site' => $user->can(PermissionEnum::ANALYTICS_FILTER_SITE),
        ];
    }

    /**
     * @param  array{company_id: int|null, site_id: int|null, site_ids: array<int>}  $scope
     * @return array<int, array{id: int, name: array, company_id: int}>
     */
    private function availableSitesPayload(User $user, array $resolvedSiteIds, array $scope): array
    {
        $q = Site::query();

        if ($user->isSuperAdmin()) {
            if ($scope['company_id']) {
                $q->where('company_id', $scope['company_id']);
            }
        } elseif ($user->isCompanyAdmin()) {
            $allowed = $user->getAllowedSiteIds() ?? [];
            if ($allowed === []) {
                $q->whereRaw('1=0');
            } else {
                $q->whereIn('id', $allowed);
            }
        } elseif ($user->hasRole(UserRoleEnum::SITE_MANAGER)) {
            $allowed = $user->getAllowedSiteIds() ?? [];
            if ($user->current_site_id) {
                $allowed[] = (int) $user->current_site_id;
            }
            $allowed = array_values(array_unique(array_map('intval', $allowed)));
            if ($allowed === []) {
                $q->whereRaw('1=0');
            } else {
                $q->whereIn('id', $allowed);
            }
        } else {
            $q->whereIn('id', $resolvedSiteIds);
        }

        return $q->select(['id', 'name', 'company_id'])
            ->orderBy('id')
            ->get()
            ->map(fn (Site $s) => [
                'id' => $s->id,
                'name' => $s->getTranslations('name'),
                'company_id' => $s->company_id,
            ])
            ->values()
            ->all();
    }
}
