<?php

namespace App\Http\Controllers\Dashboard\Home;

use App\Enums\PermissionEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\UserRecentActivityResource;
use App\Models\Company;
use App\Models\Site;
use App\Models\SystemLog;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\DashboardCardService;
use App\Support\DashboardDateRange;
use App\Support\HomeDashboardScope;
use Illuminate\Http\Request;

class HomeDashboardController extends Controller
{
    public function __construct(
        private DashboardCardService $dashboardCardService
    ) {
        // Owner decision (Dec 22): the home dashboard needs its permission; the web page already
        // asked for it, the API didn't, so a role without it could read the site's dashboard.
        $this->middleware('permission:'.PermissionEnum::DASHBOARD_HOME_VIEW);
    }

    public function __invoke(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return $this->showMessage('Unauthenticated.', 401);
        }

        $scope = HomeDashboardScope::resolve($request, $user);
        $siteIds = $scope['site_ids'];
        $dateRange = DashboardDateRange::resolve($request);

        // If a non-admin role has no current site, return empty dashboard.
        if ($siteIds === []) {
            $cards = $this->cardsPayload($this->dashboardCardService->summary([], $dateRange));

            return $this->responseWithData([
                'cards' => $cards,
                'kpis' => $this->emptyKpis(),
                'charts' => $this->emptyCharts(),
                'recent_activity' => [],
                'filters' => [
                    'available_companies' => $user->isSuperAdmin()
                        ? Company::query()->select(['id', 'name'])->orderBy('name')->get()
                        : [],
                    'available_sites' => [],
                    'applied' => [
                        'company_id' => $scope['company_id'],
                        'site_id' => $scope['site_id'],
                        'date_preset' => $dateRange['preset'],
                        'start_date' => $dateRange['start']->toDateString(),
                        'end_date' => $dateRange['end']->toDateString(),
                        'custom_override' => $dateRange['custom_override'],
                    ],
                ],
            ]);
        }

        $monthStart = now()->startOfMonth()->startOfDay();
        $monthEnd = now()->endOfMonth()->endOfDay();

        $baseWorkOrders = WorkOrder::query()->departmentVisibleTo()->whereIn('site_id', $siteIds);

        $cardCounts = $this->dashboardCardService->summary($siteIds, $dateRange);

        $activeUsers = User::query()
            ->where('status', UserStatusEnum::ACTIVE)
            ->where(function ($q) use ($siteIds) {
                $q->whereHas('currentSiteById', fn ($s) => $s->whereIn('id', $siteIds))
                    ->orWhereHas('assignedSites', fn ($s) => $s->whereIn('sites.id', $siteIds));
            })
            ->count();

        $cardCounts['active_users'] = $activeUsers;
        $cards = $this->cardsPayload($cardCounts);

        $recentActivity = SystemLog::query()
            ->forEveryone()
            ->whereIn('site_id', $siteIds)
            ->latest('id')
            ->limit(5)
            ->get();

        $charts = [
            'sla_compliance_trend' => $this->slaComplianceTrend($siteIds),
            'source' => $this->sourceDistribution($siteIds),
            'urgency' => $this->urgencyDistribution($siteIds),
        ];

        $availableCompanies = $user->isSuperAdmin()
            ? Company::query()->select(['id', 'name'])->orderBy('name')->get()
            : [];

        $availableSitesQuery = Site::query();
        if ($user->isSuperAdmin()) {
            if ($scope['company_id']) {
                $availableSitesQuery->where('company_id', $scope['company_id']);
            }
        } elseif ($user->isCompanyAdmin()) {
            $allowed = $user->getAllowedSiteIds() ?? [];
            if ($allowed === []) {
                $availableSitesQuery->whereRaw('1=0');
            } else {
                $availableSitesQuery->whereIn('id', $allowed);
            }
        } elseif ($user->hasRole(\App\Enums\UserRoleEnum::SITE_MANAGER)) {
            $allowed = $user->getAllowedSiteIds() ?? [];
            if ($user->current_site_id) {
                $allowed[] = (int) $user->current_site_id;
            }
            $allowed = array_values(array_unique(array_map('intval', $allowed)));
            if ($allowed === []) {
                $availableSitesQuery->whereRaw('1=0');
            } else {
                $availableSitesQuery->whereIn('id', $allowed);
            }
        } else {
            $availableSitesQuery->whereIn('id', $siteIds);
        }

        $availableSites = $availableSitesQuery
            ->select(['id', 'name', 'company_id'])
            ->orderBy('id')
            ->get()
            ->map(fn (Site $s) => [
                'id' => $s->id,
                'name' => $s->getTranslations('name'),
                'company_id' => $s->company_id,
            ])
            ->values()
            ->all();

        return $this->responseWithData([
            'permissions' => [
                'can_view' => $user->can(\App\Enums\PermissionEnum::DASHBOARD_HOME_VIEW),
                'can_filter_company' => $user->can(\App\Enums\PermissionEnum::DASHBOARD_HOME_FILTER_COMPANY),
                'can_filter_site' => $user->can(\App\Enums\PermissionEnum::DASHBOARD_HOME_FILTER_SITE),
            ],
            'cards' => $cards,
            'kpis' => [
                'open_ppms_pending' => $cardCounts[DashboardCardService::CARD_OPEN_PPMS_PENDING],
                'open_corrective_pending' => $cardCounts[DashboardCardService::CARD_OPEN_CORRECTIVE],
                'completed_ppm' => $cardCounts[DashboardCardService::CARD_COMPLETED_PPM],
                'completed_corrective' => $cardCounts[DashboardCardService::CARD_COMPLETED_CORRECTIVE],
                'ppm_sla_breaches' => $cardCounts[DashboardCardService::CARD_PPM_SLA_BREACHES],
                'corrective_sla_breaches' => $cardCounts[DashboardCardService::CARD_CORRECTIVE_SLA_BREACHES],
                'active_assets' => $cardCounts[DashboardCardService::CARD_ACTIVE_ASSETS],
                'active_users' => $activeUsers,
            ],
            'charts' => $charts,
            'recent_activity' => UserRecentActivityResource::collection($recentActivity),
            'filters' => [
                'available_companies' => $availableCompanies,
                'available_sites' => $availableSites,
                'applied' => [
                    'company_id' => $scope['company_id'],
                    'site_id' => $scope['site_id'],
                    'date_preset' => $dateRange['preset'],
                    'start_date' => $dateRange['start']->toDateString(),
                    'end_date' => $dateRange['end']->toDateString(),
                    'custom_override' => $dateRange['custom_override'],
                ],
            ],
        ]);
    }

    /**
     * @param  array<string,int>  $counts
     * @return array<string,array{key:string,label:string,count:int}>
     */
    private function cardsPayload(array $counts): array
    {
        return [
            DashboardCardService::CARD_SOFT_SERVICES_PPM => [
                'key' => DashboardCardService::CARD_SOFT_SERVICES_PPM,
                'label' => 'Soft Services PPM',
                'count' => (int) ($counts[DashboardCardService::CARD_SOFT_SERVICES_PPM] ?? 0),
            ],
            DashboardCardService::CARD_HARD_SERVICES_PPM => [
                'key' => DashboardCardService::CARD_HARD_SERVICES_PPM,
                'label' => 'Hard Services PPM',
                'count' => (int) ($counts[DashboardCardService::CARD_HARD_SERVICES_PPM] ?? 0),
            ],
            DashboardCardService::CARD_OPEN_PPMS_PENDING => [
                'key' => DashboardCardService::CARD_OPEN_PPMS_PENDING,
                'label' => 'Open PPMs Pending',
                'count' => (int) ($counts[DashboardCardService::CARD_OPEN_PPMS_PENDING] ?? 0),
            ],
            DashboardCardService::CARD_OPEN_CORRECTIVE => [
                'key' => DashboardCardService::CARD_OPEN_CORRECTIVE,
                'label' => 'Open Corrective',
                'count' => (int) ($counts[DashboardCardService::CARD_OPEN_CORRECTIVE] ?? 0),
            ],
            DashboardCardService::CARD_COMPLETED_PPM => [
                'key' => DashboardCardService::CARD_COMPLETED_PPM,
                'label' => 'Completed PPM',
                'count' => (int) ($counts[DashboardCardService::CARD_COMPLETED_PPM] ?? 0),
            ],
            DashboardCardService::CARD_COMPLETED_CORRECTIVE => [
                'key' => DashboardCardService::CARD_COMPLETED_CORRECTIVE,
                'label' => 'Completed Corrective',
                'count' => (int) ($counts[DashboardCardService::CARD_COMPLETED_CORRECTIVE] ?? 0),
            ],
            DashboardCardService::CARD_PPM_SLA_BREACHES => [
                'key' => DashboardCardService::CARD_PPM_SLA_BREACHES,
                'label' => 'PPM SLA Breaches',
                'count' => (int) ($counts[DashboardCardService::CARD_PPM_SLA_BREACHES] ?? 0),
            ],
            DashboardCardService::CARD_CORRECTIVE_SLA_BREACHES => [
                'key' => DashboardCardService::CARD_CORRECTIVE_SLA_BREACHES,
                'label' => 'Corrective SLA Breaches',
                'count' => (int) ($counts[DashboardCardService::CARD_CORRECTIVE_SLA_BREACHES] ?? 0),
            ],
            DashboardCardService::CARD_ACTIVE_ASSETS => [
                'key' => DashboardCardService::CARD_ACTIVE_ASSETS,
                'label' => 'Active Assets',
                'count' => (int) ($counts[DashboardCardService::CARD_ACTIVE_ASSETS] ?? 0),
            ],
            'active_users' => [
                'key' => 'active_users',
                'label' => 'Active Users',
                'count' => (int) ($counts['active_users'] ?? 0),
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function emptyKpis(): array
    {
        return [
            'open_ppms_pending' => 0,
            'open_corrective_pending' => 0,
            'completed_ppm' => 0,
            'completed_corrective' => 0,
            'ppm_sla_breaches' => 0,
            'corrective_sla_breaches' => 0,
            'active_assets' => 0,
            'active_users' => 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyCharts(): array
    {
        return [
            'sla_compliance_trend' => [],
            'source' => [],
            'urgency' => [],
        ];
    }

    /**
     * @return array<int, array{month: string, percent: int, total: int, compliant: int}>
     */
    private function slaComplianceTrend(array $siteIds): array
    {
        $points = [];

        // Last 6 months including current month.
        $cursor = now()->copy()->startOfMonth()->subMonths(5);
        for ($i = 0; $i < 6; $i++) {
            $start = $cursor->copy()->startOfMonth()->startOfDay();
            $end = $cursor->copy()->endOfMonth()->endOfDay();

            $closed = WorkOrder::query()->departmentVisibleTo()
                ->whereIn('site_id', $siteIds)
                ->whereNotNull('completed_at')
                ->whereBetween('completed_at', [$start, $end])
                ->whereNotNull('target_resolution_at');

            $total = (clone $closed)->count();
            $compliant = (clone $closed)->whereColumn('completed_at', '<=', 'target_resolution_at')->count();
            $percent = $total > 0 ? (int) round(($compliant / $total) * 100) : 0;

            $points[] = [
                'month' => $cursor->format('Y-m'),
                'percent' => $percent,
                'total' => $total,
                'compliant' => $compliant,
            ];

            $cursor->addMonth();
        }

        return $points;
    }

    /**
     * @return array<string, array{label: string, count: int, percentage: int}>
     */
    private function sourceDistribution(array $siteIds): array
    {
        $start = now()->copy()->subDays(30)->startOfDay();
        $end = now()->copy()->endOfDay();

        $base = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->whereBetween('created_at', [$start, $end]);

        $total = (clone $base)->count();
        $ppm = (clone $base)->where('work_order_type', WorkOrderTypeEnum::PPM)->count();
        $cm = (clone $base)->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE)->count();

        return [
            'ppm' => [
                'label' => 'PPM',
                'count' => $ppm,
                'percentage' => $total > 0 ? (int) round(($ppm / $total) * 100) : 0,
            ],
            'cm' => [
                'label' => 'CM',
                'count' => $cm,
                'percentage' => $total > 0 ? (int) round(($cm / $total) * 100) : 0,
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, count: int, percentage: int}>
     */
    private function urgencyDistribution(array $siteIds): array
    {
        $base = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('site_id', $siteIds)
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED);

        $total = (clone $base)->count();

        $counts = [];
        foreach (WorkOrderPriorityEnum::labels() as $value => $label) {
            $count = (clone $base)->where('priority', (int) $value)->count();
            $counts[(string) $value] = [
                'label' => $label,
                'count' => $count,
                'percentage' => $total > 0 ? (int) round(($count / $total) * 100) : 0,
            ];
        }

        return $counts;
    }
}
