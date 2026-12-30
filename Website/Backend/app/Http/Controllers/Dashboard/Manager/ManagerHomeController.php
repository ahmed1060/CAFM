<?php

namespace App\Http\Controllers\Dashboard\Manager;

use App\Enums\PpmPlanStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\UserRecentActivityResource;
use App\Models\Asset;
use App\Models\PpmPlan;
use App\Models\SystemLog;
use App\Models\WorkOrder;
use Illuminate\Http\Request;

class ManagerHomeController extends Controller
{
    /**
     * Ensure the current user is a site manager and return current site id.
     *
     * @return int|null Null means response already returned (forbidden).
     */
    private function resolveManagerSiteId(Request $request): ?int
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole(UserRoleEnum::SITE_MANAGER)) {
            return null;
        }

        return (int) ($user->current_site_id ?? 0);
    }

    /**
     * Manager dashboard home cards for current site.
     */
    public function home(Request $request)
    {
        $siteId = $this->resolveManagerSiteId($request);
        if ($siteId === null) {
            return $this->showMessage('Forbidden.', 403);
        }

        if (! $siteId) {
            return $this->responseWithData([
                'total_assets' => 0,
                'active_ppms' => 0,
                'this_month' => 0,
                'pending' => 0,
                'recent_activity' => [],
            ]);
        }

        $totalAssets = Asset::query()
            ->where('site_id', $siteId)
            ->count();

        $activePpms = PpmPlan::query()
            ->where('site_id', $siteId)
            ->where('status', PpmPlanStatusEnum::ACTIVE)
            ->count();

        $monthStart = now()->startOfMonth()->startOfDay();
        $monthEnd = now()->endOfMonth()->endOfDay();

        $thisMonth = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->count();

        $pending = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->where('status', WorkOrderStatusEnum::PENDING_REVIEW)
            ->count();

        $recentActivity = SystemLog::query()
            ->where('site_id', $siteId)
            ->where('subject_type', WorkOrder::class)
            ->latest('id')
            ->limit(5)
            ->get();

        return $this->responseWithData([
            'total_assets' => $totalAssets,
            'active_ppms' => $activePpms,
            'this_month' => $thisMonth,
            'pending' => $pending,
            'recent_activity' => UserRecentActivityResource::collection($recentActivity),
        ]);
    }

    /**
     * Manager analytics (Year to Date) for current site.
     */
    public function analytics(Request $request)
    {
        $siteId = $this->resolveManagerSiteId($request);
        if ($siteId === null) {
            return $this->showMessage('Forbidden.', 403);
        }

        if (! $siteId) {
            return $this->responseWithData([
                'total_tasks' => 0,
                'completion_rate' => 0,
                'avg_response' => '0h',
                'work_distribution' => [
                    'ppm' => ['label' => 'PPM', 'count' => 0, 'percentage' => 0],
                    'corrective_maintenance' => ['label' => 'Corrective Maintenance', 'count' => 0, 'percentage' => 0],
                ],
            ]);
        }

        $ytdStart = now()->startOfYear()->startOfDay();
        $ytdEnd = now()->endOfDay();

        $base = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->whereBetween('created_at', [$ytdStart, $ytdEnd]);

        $totalTasks = (clone $base)->count();
        $completedTasks = (clone $base)->whereNotNull('completed_at')->count();
        $completionRate = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

        $avgResponseSeconds = (clone $base)
            ->whereNotNull('responded_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, created_at, responded_at)) as avg_seconds')
            ->value('avg_seconds');

        $avgResponseHours = $avgResponseSeconds !== null
            ? round(((float) $avgResponseSeconds) / 3600, 1)
            : 0.0;

        $ppmCount = (clone $base)
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->count();

        $correctiveCount = (clone $base)
            ->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE)
            ->count();

        return $this->responseWithData([
            'total_tasks' => $totalTasks,
            'completion_rate' => $completionRate,
            'avg_response' => rtrim(rtrim(number_format($avgResponseHours, 1, '.', ''), '0'), '.') . 'h',
            'work_distribution' => [
                'ppm' => [
                    'label' => 'PPM',
                    'count' => $ppmCount,
                    'percentage' => $totalTasks > 0 ? (int) round(($ppmCount / $totalTasks) * 100) : 0,
                ],
                'corrective_maintenance' => [
                    'label' => 'Corrective Maintenance',
                    'count' => $correctiveCount,
                    'percentage' => $totalTasks > 0 ? (int) round(($correctiveCount / $totalTasks) * 100) : 0,
                ],
            ],
        ]);
    }
}
