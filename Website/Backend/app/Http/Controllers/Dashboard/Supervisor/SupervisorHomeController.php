<?php

namespace App\Http\Controllers\Dashboard\Supervisor;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\DepartmentSummaryResource;
use App\Http\Resources\Dashboard\SupervisorAvailableTechnicianResource;
use App\Http\Resources\Dashboard\SupervisorTaskDetailWorkOrderResource;
use App\Http\Resources\Dashboard\SupervisorTeamMemberResource;
use App\Http\Resources\Dashboard\SupervisorUnassignedTaskResource;
use App\Http\Resources\Dashboard\SupervisorWorkOrderTaskResource;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\CorrectiveAssignableTechnicians;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SupervisorHomeController extends Controller
{
    /**
     * Supervisor dashboard home: team size, work order counts, recent unassigned tasks.
     */
    public function home(Request $request)
    {
        $user = $request->user();

        if (! $this->canUseSupervisorHome($user)) {
            return $this->showMessage('Forbidden.', 403);
        }

        $siteId = $this->resolveSiteId($request, $user);

        $teamMembersCount = $this->teamQuery($user, $siteId)->count();

        $baseWorkOrders = WorkOrder::query()->departmentVisibleTo()->where('site_id', $siteId);

        $openTasksCount = (clone $baseWorkOrders)
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->count();

        $pendingCount = (clone $baseWorkOrders)
            ->where('status', WorkOrderStatusEnum::PENDING_REVIEW)
            ->count();

        $doneCount = (clone $baseWorkOrders)
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->count();

        $unassignedTasks = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->whereNull('assigned_to')
            ->with(['site', 'department'])
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return $this->responseData([
            'team_members_count' => $teamMembersCount,
            'open_tasks_count' => $openTasksCount,
            'pending_count' => $pendingCount,
            'done_count' => $doneCount,
            'unassigned_tasks' => SupervisorUnassignedTaskResource::collection($unassignedTasks),
        ]);
    }

    /**
     * Supervisor profile for mobile: identity, contact, site, and site-scoped performance stats.
     * Query: site_id (required for super admin only).
     */
    public function profile(Request $request)
    {
        $user = $request->user();

        if (! $this->canUseSupervisorHome($user)) {
            return $this->showMessage('Forbidden.', Response::HTTP_FORBIDDEN);
        }

        $siteId = $this->resolveSiteId($request, $user);
        $site = Site::query()->find($siteId);

        $teamMembersCount = $this->teamQuery($user, $siteId)->count();

        $tasksAssignedCount = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->whereNotNull('assigned_to')
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->count();

        $tasksCompletedTotal = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->count();

        $monthStart = now()->copy()->startOfMonth()->startOfDay();
        $monthEnd = now()->copy()->endOfMonth()->endOfDay();

        $tasksCompletedThisMonth = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$monthStart, $monthEnd])
            ->count();

        return $this->responseData([
            'name' => $user->full_name,
            'role' => $user->hasRole(UserRoleEnum::SUPERVISOR)
                ? 'Supervisor'
                : Str::headline((string) $user->getRoleNames()->first()),
            'avatar_url' => $user->avatar_url,
            'contact_info' => [
                'email' => $user->email,
                'phone' => $user->phone,
                'location' => $site ? $site->getTranslations('name') : null,
            ],
            'performance_stats' => [
                'team_members_count' => $teamMembersCount,
                'tasks_assigned_count' => $tasksAssignedCount,
                'tasks_completed_total' => $tasksCompletedTotal,
                'tasks_completed_this_month' => $tasksCompletedThisMonth,
            ],
        ]);
    }

    /**
     * Supervisor mobile dashboard: team overview, tasks this week (by day), top performers.
     * Query: site_id (required for super admin only).
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();

        if (! $this->canUseSupervisorHome($user)) {
            return $this->showMessage('Forbidden.', Response::HTTP_FORBIDDEN);
        }

        $siteId = $this->resolveSiteId($request, $user);

        $totalTeam = $this->teamQuery($user, $siteId)->count();
        $onDuty = $this->teamQuery($user, $siteId)
            ->where('status', UserStatusEnum::ACTIVE)
            ->count();

        $activeTasks = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->count();

        $weekStart = now()->copy()->startOfWeek(CarbonInterface::MONDAY)->startOfDay();
        $weekEnd = now()->copy()->endOfWeek(CarbonInterface::SUNDAY)->endOfDay();
        $today = now()->copy()->startOfDay();

        $tasksThisWeek = [];
        $cursor = $weekStart->copy();
        while ($cursor->lte($weekEnd) && $cursor->lte($today)) {
            $counts = $this->dayTaskCountsForSite($siteId, $cursor);
            $tasksThisWeek[] = [
                'date' => $cursor->toDateString(),
                'day_name' => $cursor->copy()->locale('en')->translatedFormat('l'),
                'is_today' => $cursor->isSameDay($today),
                'completed' => $counts['completed'],
                'total' => $counts['total'],
            ];
            $cursor->addDay();
        }

        $topPerformers = $this->topPerformersThisWeek($user, $siteId, $weekStart, $weekEnd);

        return $this->responseData([
            'team_overview' => [
                'total_team' => $totalTeam,
                'on_duty' => $onDuty,
                'active_tasks' => $activeTasks,
            ],
            'week' => [
                'start' => $weekStart->toDateString(),
                'end' => $weekEnd->toDateString(),
            ],
            'tasks_this_week' => $tasksThisWeek,
            'top_performers' => $topPerformers,
        ]);
    }

    /**
     * List work orders for the supervisor's current site with tab filters:
     * all | unassigned (no assignee) | pending (PENDING_REVIEW) | done (CLOSED).
     *
     * Query: filter (optional, default all), page, per_page, site_id (super admin only).
     */
    public function tasks(Request $request)
    {
        $user = $request->user();

        if (! $this->canUseSupervisorHome($user)) {
            return $this->showMessage('Forbidden.', 403);
        }

        $siteId = $this->resolveSiteId($request, $user);

        $filter = strtolower((string) $request->input('filter', 'all'));
        $allowedFilters = ['all', 'unassigned', 'pending', 'done'];
        if (! in_array($filter, $allowedFilters, true)) {
            return $this->showMessage('Invalid filter. Allowed: all, unassigned, pending, done.', 422);
        }

        $query = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->with(['site', 'department', 'assignedTo'])
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at');

        match ($filter) {
            'unassigned' => $query->whereNull('assigned_to'),
            'pending' => $query->where('status', WorkOrderStatusEnum::PENDING_REVIEW),
            'done' => $query->where('status', WorkOrderStatusEnum::CLOSED),
            default => null,
        };

        $perPage = (int) $request->input('per_page', 15);
        $perPage = max(1, min($perPage, 100));
        $page = max(1, (int) $request->input('page', 1));

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return $this->responseData([
            'filter' => $filter,
            'data' => SupervisorWorkOrderTaskResource::collection($paginator->items())->resolve(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * The supervisor's team at their current site (team list for UI cards).
     *
     * Query: page, per_page, site_id (super admin only).
     */
    public function members(Request $request)
    {
        $user = $request->user();

        if (! $this->canUseSupervisorHome($user)) {
            return $this->showMessage('Forbidden.', 403);
        }

        $siteId = $this->resolveSiteId($request, $user);
        $site = Site::query()->find($siteId);

        if (! $site) {
            return $this->showMessage('Site not found.', 404);
        }

        $query = $this->teamQuery($user, $siteId)
            ->with(['department', 'assignedDepartments'])
            ->withCount([
                'assignedWorkOrders as active_tasks_count' => function ($q) use ($siteId) {
                    $q->departmentVisibleTo()
                        ->where('site_id', $siteId)
                        ->where('status', '!=', WorkOrderStatusEnum::CLOSED);
                },
            ])
            ->orderBy('first_name')
            ->orderBy('last_name');

        $perPage = (int) $request->input('per_page', 15);
        $perPage = max(1, min($perPage, 100));
        $page = max(1, (int) $request->input('page', 1));

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);
        $paginator->getCollection()->each(function (User $member) use ($site) {
            $member->setRelation('supervisorSite', $site);
        });

        return $this->responseData([
            'data' => SupervisorTeamMemberResource::collection($paginator->items())->resolve(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Work order detail for assignment UI + technicians on this site who are available (active account).
     */
    public function taskDetails(Request $request, string $id)
    {
        $user = $request->user();

        if (! $this->canUseSupervisorHome($user)) {
            return $this->showMessage('Forbidden.', Response::HTTP_FORBIDDEN);
        }

        $workOrder = WorkOrder::query()->departmentVisibleTo()
            ->with(['site', 'department', 'assignedTo'])
            ->find($id);

        if (! $workOrder) {
            return $this->showMessage('Work order not found.', Response::HTTP_NOT_FOUND);
        }

        Gate::authorize('access-site', (int) $workOrder->site_id);

        if (! $user->isSuperAdmin() && (int) $user->current_site_id !== (int) $workOrder->site_id) {
            return $this->showMessage('Work order not found.', Response::HTTP_NOT_FOUND);
        }

        $siteId = (int) $workOrder->site_id;
        $forcedDepartmentIds = CorrectiveAssignableTechnicians::departmentIdsForWorkOrder($workOrder);

        $availableTechnicians = CorrectiveAssignableTechnicians::query(
            $user,
            $siteId,
            $forcedDepartmentIds
        )
            ->with(['department', 'assignedDepartments'])
            ->withCount([
                'assignedWorkOrders as active_tasks_count' => function ($q) use ($siteId) {
                    $q->where('site_id', $siteId)
                        ->where('status', '!=', WorkOrderStatusEnum::CLOSED);
                },
            ])
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        return $this->responseData([
            'task' => SupervisorTaskDetailWorkOrderResource::make($workOrder)->resolve(),
            'available_technicians' => SupervisorAvailableTechnicianResource::collection($availableTechnicians)->resolve(),
        ]);
    }

    /**
     * Team performance analytics for the supervisor's site (calendar month).
     *
     * Query: optional year + month (together) for a specific month; site_id required for super admin.
     */
    public function analytics(Request $request)
    {
        $user = $request->user();

        if (! $this->canUseSupervisorHome($user) || ! $user->can(PermissionEnum::ANALYTICS_VIEW)) {
            return $this->showMessage('Forbidden.', Response::HTTP_FORBIDDEN);
        }

        $hasYear = $request->filled('year');
        $hasMonth = $request->filled('month');
        if ($hasYear !== $hasMonth) {
            return $this->showMessage('Provide both year and month, or neither to use the current month.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($hasYear) {
            $request->validate([
                'year' => ['required', 'integer', 'min:2000', 'max:2100'],
                'month' => ['required', 'integer', 'min:1', 'max:12'],
            ]);
        }

        $siteId = $this->resolveSiteId($request, $user);

        if ($hasYear) {
            $start = Carbon::create((int) $request->input('year'), (int) $request->input('month'), 1)->startOfDay();
        } else {
            $start = now()->copy()->startOfMonth()->startOfDay();
        }
        $end = (clone $start)->endOfMonth()->endOfDay();

        $createdThisMonthBase = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->whereBetween('created_at', [$start, $end]);

        $totalTasks = (clone $createdThisMonthBase)->count();

        $completedTasks = (clone $createdThisMonthBase)
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->whereNotNull('completed_at')
            ->count();

        $successRate = $totalTasks > 0
            ? round(100 * $completedTasks / $totalTasks, 1)
            : 0.0;

        $completedForAvg = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->whereBetween('created_at', [$start, $end])
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->whereNotNull('completed_at')
            ->whereNotNull('created_at')
            ->get(['created_at', 'completed_at']);

        $averageCompletionHours = null;
        if ($completedForAvg->isNotEmpty()) {
            $avgMinutes = $completedForAvg->avg(
                fn (WorkOrder $w) => $w->created_at->diffInMinutes($w->completed_at)
            );
            $averageCompletionHours = round((float) $avgMinutes / 60, 1);
        }

        $aggregates = WorkOrder::query()->departmentVisibleTo()->toBase()
            ->where('site_id', $siteId)
            ->whereNotNull('assigned_to')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$start, $end])
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->groupBy('assigned_to')
            ->select('assigned_to')
            ->selectRaw('COUNT(*) as total_tasks')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL AND completed_at <= target_resolution_at THEN 1 ELSE 0 END) as on_time_count')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL AND completed_at > target_resolution_at THEN 1 ELSE 0 END) as delayed_count')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NULL THEN 1 ELSE 0 END) as no_sla_count')
            ->get()
            ->keyBy(fn ($row) => (int) $row->assigned_to);

        $technicians = $this->teamQuery($user, $siteId)
            ->where('status', UserStatusEnum::ACTIVE)
            ->with(['department', 'assignedDepartments'])
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $team = $technicians->map(function (User $tech) use ($aggregates) {
            $row = $aggregates->get($tech->id);

            return [
                'user_id' => $tech->id,
                'full_name' => $tech->full_name,
                'specialty' => $tech->department
                    ? $tech->department->getTranslations('name')
                    : [
                        'en' => 'Technician',
                        'ar' => 'فني',
                    ],
                // P1-42 (WO-10): every department of the technician; the single-department field stays for older apps.
                'departments' => DepartmentSummaryResource::collection($tech->allDepartments())->resolve(),
                'total_tasks' => (int) ($row->total_tasks ?? 0),
                'on_time_count' => (int) ($row->on_time_count ?? 0),
                'delayed_count' => (int) ($row->delayed_count ?? 0),
                'no_sla_count' => (int) ($row->no_sla_count ?? 0),
            ];
        })->values()->all();

        return $this->responseData([
            'period' => [
                'year' => (int) $start->format('Y'),
                'month' => (int) $start->format('n'),
                'start' => $start->toIso8601String(),
                'end' => $end->toIso8601String(),
            ],
            'summary' => [
                'total_tasks' => $totalTasks,
                'completed_tasks' => $completedTasks,
                'success_rate' => $successRate,
                'average_completion_hours' => $averageCompletionHours,
            ],
            'team' => $team,
        ]);
    }

    /**
     * The supervisor home goes by permission, not role name (mobile access, Dec 22). It needs its own
     * switch, mobile.supervisor_home ("صلاحية لكل هوم"), and, since it shows the site's team and its
     * unassigned work, the right to assign work orders too.
     */
    private function canUseSupervisorHome(User $user): bool
    {
        return $user->can(PermissionEnum::MOBILE_SUPERVISOR_HOME)
            && $user->can(PermissionEnum::WORK_ORDERS_ASSIGN);
    }

    private function resolveSiteId(Request $request, User $user): int
    {
        if ($user->isSuperAdmin()) {
            if (! $request->filled('site_id')) {
                abort(422, 'site_id is required.');
            }
            $siteId = (int) $request->input('site_id');
            Gate::authorize('access-site', $siteId);

            return $siteId;
        }

        return (int) $user->current_site_id;
    }

    /**
     * The supervisor's team: the technicians of the site who work in one of the supervisor's
     * departments, in any of theirs. A supervisor with no department has no team.
     */
    private function teamQuery(User $supervisor, int $siteId)
    {
        $departmentIds = $supervisor->getAssignedDepartmentIds();

        return User::query()
            ->whereHas('roles', function ($q) {
                $q->where('name', UserRoleEnum::TECHNICIAN);
            })
            ->whereHas('assignedSites', function ($q) use ($siteId) {
                $q->where('sites.id', $siteId);
            })
            ->where(function ($q) use ($departmentIds) {
                $q->whereIn('users.department_id', $departmentIds)
                    ->orWhereHas('assignedDepartments', function ($departments) use ($departmentIds) {
                        $departments->whereIn('departments.id', $departmentIds);
                    });
            });
    }

    /**
     * Per-day completed vs workload for the site (calendar day, app timezone).
     *
     * @return array{completed: int, total: int}
     */
    private function dayTaskCountsForSite(int $siteId, Carbon $day): array
    {
        $dayStart = $day->copy()->startOfDay();
        $dayEnd = $day->copy()->endOfDay();

        $completed = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$dayStart, $dayEnd])
            ->count();

        $total = WorkOrder::query()->departmentVisibleTo()
            ->where('site_id', $siteId)
            ->where(function ($q) use ($dayStart, $dayEnd) {
                // A PPM's deadline is 12:01 AM after its last day: it belongs to that last day.
                $q->whereBetween('target_resolution_at', [$dayStart->copy()->addMinutes(2), $dayEnd->copy()->addMinutes(2)])
                    ->orWhere(function ($q2) use ($dayStart, $dayEnd) {
                        $q2->whereNull('target_resolution_at')
                            ->whereBetween('created_at', [$dayStart, $dayEnd]);
                    });
            })
            ->count();

        $total = max($total, $completed);

        return [
            'completed' => $completed,
            'total' => $total,
        ];
    }

    /**
     * Top 3 technicians by on-time completion rate for closed work in the current week.
     *
     * @return list<array{user_id: int, full_name: string, initials: string, title: array<string, string>, performance_percent: float}>
     */
    private function topPerformersThisWeek(User $supervisor, int $siteId, Carbon $weekStart, Carbon $weekEnd): array
    {
        $rows = WorkOrder::query()->departmentVisibleTo()->toBase()
            ->where('site_id', $siteId)
            ->whereNotNull('assigned_to')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$weekStart, $weekEnd])
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->groupBy('assigned_to')
            ->select('assigned_to')
            ->selectRaw('COUNT(*) as total_tasks')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL AND completed_at <= target_resolution_at THEN 1 ELSE 0 END) as on_time_count')
            ->selectRaw('SUM(CASE WHEN target_resolution_at IS NOT NULL THEN 1 ELSE 0 END) as sla_measured')
            ->get();

        $ranked = $rows->map(function ($row) {
            $total = (int) $row->total_tasks;
            $onTime = (int) $row->on_time_count;
            $measured = (int) ($row->sla_measured ?? 0);
            $pct = $measured > 0 ? round(100 * $onTime / $measured, 1) : 0.0;

            return [
                'user_id' => (int) $row->assigned_to,
                'performance_percent' => $pct,
                'total_tasks' => $total,
            ];
        })->sort(function ($a, $b) {
            if ($a['performance_percent'] !== $b['performance_percent']) {
                return $b['performance_percent'] <=> $a['performance_percent'];
            }

            return $b['total_tasks'] <=> $a['total_tasks'];
        })->values();

        $siteTechnicianIds = $this->teamQuery($supervisor, $siteId)->pluck('users.id')->all();
        $siteTechnicianIdSet = array_flip($siteTechnicianIds);

        $topThree = $ranked
            ->filter(function ($row) use ($siteTechnicianIdSet) {
                return isset($siteTechnicianIdSet[$row['user_id']]);
            })
            ->values()
            ->take(3);

        $userIds = $topThree->pluck('user_id')->all();
        if ($userIds === []) {
            return [];
        }

        $users = User::query()
            ->whereIn('id', $userIds)
            ->with(['department', 'assignedDepartments'])
            ->get()
            ->keyBy('id');

        $out = [];
        foreach ($topThree as $row) {
            $tech = $users->get($row['user_id']);
            if (! $tech) {
                continue;
            }
            $out[] = [
                'user_id' => $tech->id,
                'full_name' => $tech->full_name,
                'initials' => $this->userInitials($tech),
                'title' => $tech->department
                    ? $tech->department->getTranslations('name')
                    : [
                        'en' => 'Technician',
                        'ar' => 'فني',
                    ],
                // P1-42 (WO-10): every department of the technician; the single-department field stays for older apps.
                'departments' => DepartmentSummaryResource::collection($tech->allDepartments())->resolve(),
                'performance_percent' => $row['performance_percent'],
            ];
        }

        return $out;
    }

    private function userInitials(User $user): string
    {
        $first = trim((string) $user->first_name);
        $last = trim((string) $user->last_name);

        if ($first !== '' && $last !== '') {
            return mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
        }

        if ($first !== '') {
            $len = mb_strlen($first);

            return mb_strtoupper(mb_substr($first, 0, min(2, $len)));
        }

        return '?';
    }
}
