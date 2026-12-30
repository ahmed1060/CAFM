<?php

namespace App\Http\Controllers\Dashboard\Users;

use App\Enums\PermissionEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Users\AssignDepartmentsRequest;
use App\Http\Requests\Dashboard\Users\AssignSitesRequest;
use App\Http\Requests\Dashboard\Users\BulkActivateUsersRequest;
use App\Http\Requests\Dashboard\Users\StoreUserRequest;
use App\Http\Requests\Dashboard\Users\UpdateUserRequest;
use App\Http\Requests\Dashboard\Users\UpdateUserStatusRequest;
use App\Http\Resources\Dashboard\UserResource;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\AuthAttemptLimiter;
use App\Services\SystemLogService;
use App\Services\UserService;
use App\Support\CorrectiveAssignableTechnicians;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    /**
     * User controller constructor.
     *
     * @param  \App\Services\UserService $userService
     */
    public function __construct(
        private UserService $userService,
        private SystemLogService $systemLogService,
    ) {
        $this->middleware('permission:'.PermissionEnum::USERS_VIEW_LIST)->only(['index', 'stats', 'technicians']);
        $this->middleware('permission:'.PermissionEnum::USERS_VIEW_DETAILS)->only(['show']);
        $this->middleware('permission:'.PermissionEnum::USERS_CREATE)->only(['store']);
        $this->middleware('permission:'.PermissionEnum::USERS_EDIT)->only(['update', 'assignDepartments']);
        $this->middleware('permission:'.PermissionEnum::USERS_DELETE)->only(['destroy']);
        $this->middleware('permission:'.PermissionEnum::USERS_ASSIGN_TO_SITE)->only(['assignSites', 'removeSite']);
        $this->middleware('permission:'.PermissionEnum::USERS_ACTIVATE)->only(['bulkActivate']);
        $this->middleware('permission:'.PermissionEnum::USERS_SUSPEND.'|'.PermissionEnum::USERS_ACTIVATE)->only(['updateStatus']);
    }

    /**
     * Display a listing of users.
     *
     * Supports filters via query string:
     * - site_id
     * - company_id (users of that company, by their company or one of its sites)
     * - department_id
     * - status
     * - role (Spatie role name: super_admin, admin, site_manager, supervisor, technician, client_user)
     * - search_key (searches in first_name, middle_name, last_name, email)
     */
    public function index(Request $request)
    {
        $authUser = $request->user();
        $roleName = $this->normalizeRoleFilterInput($request);
        $requestedSiteId = $request->input('site_id');
        $companyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        if ($requestedSiteId === '' || $requestedSiteId === null) {
            $requestedSiteId = null;
        } else {
            $requestedSiteId = (int) $requestedSiteId;
        }

        // Super admins are never included in the user listing.
        if ($roleName === UserRoleEnum::SUPER_ADMIN) {
            return $this->emptyUsersCollectionResponse();
        }

        // Everyone except super_admin is scoped to their allowed membership sites.
        // (All roles: admin/supervisor/site_manager/technician/client_user)
        $allowedSiteIds = $authUser->isSuperAdmin() ? null : ($authUser->getAllowedSiteIds() ?? []);
        if (! $authUser->isSuperAdmin() && $allowedSiteIds === []) {
            return $this->emptyUsersCollectionResponse();
        }

        if ($requestedSiteId && ! $authUser->isSuperAdmin()) {
            if (! in_array($requestedSiteId, $allowedSiteIds, true)) {
                abort(403, 'You do not have access to this site.');
            }
        }

        $users = $this->userService->list(
            withRelations: ['site', 'assignedSites', 'assignedDepartments', 'department', 'roles', 'permissions', 'currentSiteById.company'],
            orderBy: 'created_at',
            orderType: 'desc',
            enableDefaultSort: true,
            callback: function ($query) use ($roleName, $requestedSiteId, $authUser, $allowedSiteIds, $companyId) {
                $query->whereDoesntHave('roles', function ($q) {
                    $q->where('name', UserRoleEnum::SUPER_ADMIN);
                })->withoutSystemAccount();

                // Site scoping
                if ($authUser->isSuperAdmin()) {
                    if ($requestedSiteId) {
                        $this->scopeUsersToAssociatedSites($query, [$requestedSiteId]);
                    }
                } else {
                    if ($requestedSiteId) {
                        $this->scopeUsersToAssociatedSites($query, [$requestedSiteId]);
                    } else {
                        $this->scopeUsersToAssociatedSites($query, $allowedSiteIds);
                    }
                }

                if ($roleName !== null) {
                    $query->whereHas('roles', function ($q) use ($roleName) {
                        $q->where('name', $roleName);
                    });
                }

                // P1-35 follow-up: users of one company, by their company or by a site of it
                // (the same test the site manager rule uses), so the site forms list only
                // that company's site managers.
                if ($companyId !== null) {
                    $companySite = fn ($sites) => $sites->where('sites.company_id', $companyId);
                    $query->where(fn ($users) => $users
                        ->where('users.company_id', $companyId)
                        ->orWhereHas('currentSiteById', $companySite)
                        ->orWhereHas('assignedSites', $companySite));
                }
            }
        );

        if ($users instanceof LengthAwarePaginator) {
            $pageItems = $users->getCollection();
            $this->attachWorkOrderPerformanceStats($pageItems);
            $this->attachCorrectiveWorkOrderStats($pageItems);

            return UserResource::collection($users);
        }

        $users = Collection::make($users);
        $this->attachWorkOrderPerformanceStats($users);
        $this->attachCorrectiveWorkOrderStats($users);

        return UserResource::collection($users)->additional([
            'meta' => ['total' => $users->count()],
        ]);
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();
        $this->authorize('create', [User::class, $data]);
        $role = $data['role'] ?? null;
        unset($data['role']);

        // Employee ID only for non-client roles; force null for client_user
        if ($role === UserRoleEnum::CLIENT_USER) {
            $data['employee_id'] = null;
        }

        $user = $this->userService->createUser($data, $role);
        $this->userService->loadRelations($user, ['site', 'assignedSites', 'assignedDepartments', 'department', 'roles', 'permissions', 'currentSiteById.company']);

        return $this->responseResource(
            UserResource::make($user),
            ['message' => 'User created successfully'],
            201
        );
    }

    /**
     * Display the specified user.
     */
    public function show(string $id)
    {
        $user = $this->findListedUser($id);

        if (! $user) {
            return $this->showMessage('User not found', 404);
        }

        $this->authorize('view', $user);
        $this->userService->loadRelations($user, ['site', 'assignedSites', 'assignedDepartments', 'department', 'roles', 'permissions', 'currentSiteById.company']);

        $this->attachWorkOrderPerformanceStats(Collection::make([$user]));
        $this->attachCorrectiveWorkOrderStats(Collection::make([$user]));

        $latestToken = $user->tokens()
            ->orderByRaw('COALESCE(last_used_at, created_at) DESC')
            ->first(['last_used_at', 'created_at']);
        $lastLoginAt = $latestToken?->last_used_at ?? $latestToken?->created_at;

        $user->setAttribute('last_login_at', $lastLoginAt);

        $user->setRelation(
            'recentActivity',
            $this->systemLogService->recentForUser((int) $user->id)
        );

        return UserResource::make($user);
    }

    /**
     * Update the specified user.
     */
    public function update(UpdateUserRequest $request, string $id)
    {
        $user = $this->findListedUser($id);

        if (! $user) {
            return $this->showMessage('User not found', 404);
        }

        $data = $request->validated();
        $this->authorize('manage', [$user, $data]);
        $role = $data['role'] ?? null;
        unset($data['role']);

        // Employee ID only for non-client roles; force null for client_user
        if ($role === UserRoleEnum::CLIENT_USER) {
            $data['employee_id'] = null;
        }

        $user = $this->userService->updateUser($user, $data, $role);
        $this->userService->loadRelations($user, ['site', 'assignedSites', 'assignedDepartments', 'department', 'roles', 'permissions', 'currentSiteById.company']);

        return $this->responseResource(
            UserResource::make($user),
            ['message' => 'User updated successfully']
        );
    }

    /**
     * Assign multiple sites to a user (for Site Manager and Supervisor roles).
     */
    public function assignSites(AssignSitesRequest $request, string $id)
    {
        $user = $this->findListedUser($id);

        if (! $user) {
            return $this->showMessage('User not found', 404);
        }

        $this->authorize('manage', [$user, $request->validated()]);
        $user = $this->userService->assignSites($user, $request->validated()['site_ids']);

        $this->userService->loadRelations($user, ['site', 'assignedSites', 'assignedDepartments', 'roles', 'permissions', 'currentSiteById.company']);

        return $this->responseResource(
            UserResource::make($user),
            ['message' => 'Sites assigned successfully']
        );
    }

    /**
     * Assign multiple departments to a user.
     */
    public function assignDepartments(AssignDepartmentsRequest $request, string $id)
    {
        $user = $this->findListedUser($id);

        if (! $user) {
            return $this->showMessage('User not found', 404);
        }

        $this->authorize('manage', $user);
        $user = $this->userService->assignDepartments($user, $request->validated()['department_ids']);

        $this->userService->loadRelations($user, ['site', 'assignedSites', 'assignedDepartments', 'department', 'roles', 'permissions', 'currentSiteById.company']);

        return $this->responseResource(
            UserResource::make($user),
            ['message' => 'Departments assigned successfully']
        );
    }

    /**
     * Remove a site assignment from a user.
     */
    public function removeSite(string $userId, string $siteId)
    {
        $user = $this->findListedUser($userId);

        if (! $user) {
            return $this->showMessage('User not found', 404);
        }

        $this->authorize('manage', [$user, ['site_ids' => [(int) $siteId]]]);
        $user = $this->userService->removeSite($user, (int) $siteId);

        $this->userService->loadRelations($user, ['site', 'assignedSites', 'assignedDepartments', 'roles', 'permissions', 'currentSiteById.company']);

        return $this->responseResource(
            UserResource::make($user),
            ['message' => 'Site assignment removed successfully']
        );
    }

    /**
     * Remove the specified user.
     */
    public function destroy(string $id)
    {
        $user = $this->findListedUser($id);

        if (! $user) {
            return $this->showMessage('User not found', 404);
        }

        $this->authorize('manage', $user);
        $this->userService->delete($user);

        return $this->showMessage('User deleted successfully');
    }

    /**
     * Get user statistics for dashboard cards.
     *
     * Scoping (aligned with {@see index()}):
     * - Super admin: all users (optional site_id via membership or current_site_id).
     * - Site manager / admin / supervisor / others: only users tied to at least one of the current user's
     *   allowed sites (site_memberships and/or users.current_site_id); counts all roles on those sites (not technician-only).
     * - Optional site_id narrows to that site (must be in the current user's allowed sites).
     * - Optional role / status query params apply to the same base set.
     *
     * Returns:
     * - total_users: Total count of users
     * - active: Count of users with active status
     * - site_managers: Count of users with Site Manager role
     * - supervisors: Count of users with Supervisor role
     * - technicians: Count of users with Technician role
     * - clients: Count of users with Client User role
     */
    public function stats(Request $request)
    {
        $authUser = $request->user();
        $siteId = $request->input('site_id');
        $status = $request->input('status');
        $roleName = $this->normalizeRoleFilterInput($request);

        if ($roleName === UserRoleEnum::SUPER_ADMIN) {
            return $this->responseWithData($this->emptyUserStatsPayload());
        }

        $requestedSiteId = $siteId !== null && $siteId !== '' ? (int) $siteId : null;
        $allowedSiteIds = $authUser->isSuperAdmin() ? null : ($authUser->getAllowedSiteIds() ?? []);
        if (! $authUser->isSuperAdmin() && $allowedSiteIds === []) {
            return $this->responseWithData($this->emptyUserStatsPayload());
        }
        if ($requestedSiteId && ! $authUser->isSuperAdmin()) {
            if (! in_array($requestedSiteId, $allowedSiteIds, true)) {
                abort(403, 'You do not have access to this site.');
            }
        }

        $baseQuery = User::query()->withoutSystemAccount()->whereDoesntHave('roles', function ($q) {
            $q->where('name', UserRoleEnum::SUPER_ADMIN);
        });

        // Scope by site: site_memberships only (same as {@see index()}).
        if ($authUser->isSuperAdmin()) {
            if ($requestedSiteId) {
                $this->scopeUsersToAssociatedSites($baseQuery, [$requestedSiteId]);
            }
        } else {
            if ($requestedSiteId) {
                $this->scopeUsersToAssociatedSites($baseQuery, [$requestedSiteId]);
            } else {
                $this->scopeUsersToAssociatedSites($baseQuery, $allowedSiteIds);
            }
        }

        if ($status !== null && $status !== '') {
            $baseQuery->where('status', $status);
        }

        if ($roleName !== null) {
            $baseQuery->whereHas('roles', function ($q) use ($roleName) {
                $q->where('name', $roleName);
            });
        }

        $totalUsers = (clone $baseQuery)->count();
        $active = (clone $baseQuery)->where('status', UserStatusEnum::ACTIVE)->count();
        $siteManagers = (clone $baseQuery)->whereHas('roles', function ($q) {
            $q->where('name', UserRoleEnum::SITE_MANAGER);
        })->count();
        $supervisors = (clone $baseQuery)->whereHas('roles', function ($q) {
            $q->where('name', UserRoleEnum::SUPERVISOR);
        })->count();
        $technicians = (clone $baseQuery)->whereHas('roles', function ($q) {
            $q->where('name', UserRoleEnum::TECHNICIAN);
        })->count();
        $clients = (clone $baseQuery)->whereHas('roles', function ($q) {
            $q->where('name', UserRoleEnum::CLIENT_USER);
        })->count();

        return $this->responseWithData([
            'total_users' => $totalUsers,
            'active' => $active,
            'site_managers' => $siteManagers,
            'supervisors' => $supervisors,
            'technicians' => $technicians,
            'clients' => $clients,
        ]);
    }

    /**
     * Limit to users tied to the given site(s).
     *
     * Primary source of truth is site_memberships, but we include users.current_site_id as a fallback
     * for legacy rows until all environments are backfilled.
     *
     * @param  list<int>  $siteIds
     */
    private function scopeUsersToAssociatedSites(Builder $query, array $siteIds): void
    {
        $siteIds = array_values(array_unique(array_map('intval', $siteIds)));
        if ($siteIds === []) {
            return;
        }

        if (count($siteIds) === 1) {
            $siteId = $siteIds[0];
            $query->where(function (Builder $q) use ($siteId) {
                $q->whereHas('assignedSites', function ($sq) use ($siteId) {
                    $sq->where('sites.id', $siteId);
                })->orWhere('users.current_site_id', $siteId);
            });

            return;
        }

        $query->where(function (Builder $q) use ($siteIds) {
            $q->whereHas('assignedSites', function ($sq) use ($siteIds) {
                $sq->whereIn('sites.id', $siteIds);
            })->orWhereIn('users.current_site_id', $siteIds);
        });
    }

    /**
     * Work-order ticket stats per assignee (closed count, active, overdue, avg first-response time).
     *
     * @param  Collection<int, User>  $users
     */
    private function attachWorkOrderPerformanceStats(Collection $users): void
    {
        if ($users->isEmpty()) {
            return;
        }

        $userIds = $users->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        $completedByUser = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('assigned_to', $userIds)
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->groupBy('assigned_to')
            ->selectRaw('assigned_to as user_id, COUNT(*) as cnt')
            ->get()
            ->keyBy(fn ($row) => (int) $row->user_id);

        $activeByUser = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('assigned_to', $userIds)
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->groupBy('assigned_to')
            ->selectRaw('assigned_to as user_id, COUNT(*) as cnt')
            ->get()
            ->keyBy(fn ($row) => (int) $row->user_id);

        $overdueByUser = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('assigned_to', $userIds)
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->whereNotNull('target_resolution_at')
            ->where('target_resolution_at', '<', now())
            ->groupBy('assigned_to')
            ->selectRaw('assigned_to as user_id, COUNT(*) as cnt')
            ->get()
            ->keyBy(fn ($row) => (int) $row->user_id);

        $avgByUser = WorkOrder::query()->departmentVisibleTo()
            ->whereIn('assigned_to', $userIds)
            ->whereNotNull('responded_at')
            ->whereNotNull('created_at')
            ->groupBy('assigned_to')
            ->selectRaw('assigned_to as user_id, AVG(TIMESTAMPDIFF(MINUTE, created_at, responded_at)) as avg_minutes')
            ->get()
            ->keyBy(fn ($row) => (int) $row->user_id);

        foreach ($users as $user) {
            $id = (int) $user->id;
            $avgRaw = $avgByUser->get($id)?->avg_minutes;
            $avgMinutesVal = $avgRaw !== null ? (float) $avgRaw : null;
            $avgResponseHours = $avgMinutesVal !== null
                ? round($avgMinutesVal / 60, 1)
                : 0.0;
            $avgResponseMinutesRounded = $avgMinutesVal !== null
                ? (int) round($avgMinutesVal)
                : 0;

            $user->setAttribute('completed_tickets', (int) ($completedByUser->get($id)?->cnt ?? 0));
            $user->setAttribute('active_tickets', (int) ($activeByUser->get($id)?->cnt ?? 0));
            $user->setAttribute('overdue_tickets', (int) ($overdueByUser->get($id)?->cnt ?? 0));
            $user->setAttribute('avg_response_time_hours', $avgResponseHours);
            $user->setAttribute('avg_response_time', rtrim(rtrim(number_format($avgResponseHours, 1, '.', ''), '0'), '.') . 'h');
            $user->setAttribute('avg_response_time_minutes', $avgResponseMinutesRounded);
            $user->setAttribute('avg_response_time_display', $this->formatAvgResponseDisplay($avgResponseMinutesRounded));
        }
    }

    /**
     * Corrective work-order active count and completion rate per assignee (technician cards).
     *
     * @param  Collection<int, User>  $users
     */
    private function attachCorrectiveWorkOrderStats(Collection $users): void
    {
        if ($users->isEmpty()) {
            return;
        }

        $userIds = $users->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        // Statuses that count as "active" for a technician:
        // ON_HOLD and PENDING_REVIEW are included — the technician still owns the WO.
        // REASSIGNED is included — the WO was routed to this technician via reassignment.
        $statusOpen = [
            WorkOrderStatusEnum::ASSIGNED,
            WorkOrderStatusEnum::RESPONDING,
            WorkOrderStatusEnum::IN_PROGRESS,
            WorkOrderStatusEnum::ON_HOLD,
            WorkOrderStatusEnum::PENDING_REVIEW,
            WorkOrderStatusEnum::REASSIGNED,
        ];

        $statsByUser = WorkOrder::query()->departmentVisibleTo()
            ->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE)
            ->whereIn('assigned_to', $userIds)
            ->groupBy('assigned_to')
            ->selectRaw('assigned_to as user_id, COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN status = ' . WorkOrderStatusEnum::CLOSED . ' THEN 1 ELSE 0 END) as completed_count')
            ->selectRaw('SUM(CASE WHEN status IN (' . implode(',', $statusOpen) . ') THEN 1 ELSE 0 END) as active_count')
            ->get()
            ->keyBy(fn ($row) => (int) $row->user_id);

        foreach ($users as $user) {
            $stats = $statsByUser->get((int) $user->id);
            $total = (int) ($stats->total_count ?? 0);
            $completed = (int) ($stats->completed_count ?? 0);
            $active = (int) ($stats->active_count ?? 0);
            $completionRate = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

            $user->setAttribute('active_corrective_work_orders', $active);
            $user->setAttribute('total_corrective_work_orders', $total);
            $user->setAttribute('completed_corrective_work_orders', $completed);
            $user->setAttribute('corrective_completion_rate', $completionRate);
        }
    }

    private function emptyUsersCollectionResponse(): AnonymousResourceCollection
    {
        return UserResource::collection(collect([]))->additional([
            'meta' => ['total' => 0],
        ]);
    }

    private function formatAvgResponseDisplay(int $minutes): string
    {
        if ($minutes <= 0) {
            return '0m';
        }
        if ($minutes < 60) {
            return $minutes.'m';
        }
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $m === 0 ? "{$h}h" : "{$h}h {$m}m";
    }

    /**
     * Normalize ?role= / ?roles= (array from some clients) and validate against {@see UserRoleEnum}.
     */
    private function normalizeRoleFilterInput(Request $request): ?string
    {
        $role = $request->input('role');
        if ($role === null || $role === '') {
            $role = $request->input('roles');
        }
        if (is_array($role)) {
            $role = $role[0] ?? null;
        }
        if (! is_string($role)) {
            return null;
        }
        $role = trim($role);
        if ($role === '') {
            return null;
        }
        if (! in_array($role, UserRoleEnum::all(), true)) {
            return null;
        }

        return $role;
    }

    /**
     * @return array<string, int>
     */
    private function emptyUserStatsPayload(): array
    {
        return [
            'total_users' => 0,
            'active' => 0,
            'site_managers' => 0,
            'supervisors' => 0,
            'technicians' => 0,
            'clients' => 0,
        ];
    }

    /**
     * Deactivate or update user status.
     */
    public function updateStatus(UpdateUserStatusRequest $request, User $user)
    {
        abort_if($user->is_system, 404, 'User not found');
        $this->authorize('manage', $user);
        $data = $request->validated();
        // CC-28: the same path as the edit form, so a technician's open work is handed back or flagged.
        $user = $this->userService->updateUser($user, ['status' => $data['status']]);

        return $this->responseResource(
            UserResource::make($user),
            ['message' => 'User status updated successfully'],
            200
        );
    }

    /**
     * CC-37: let someone sign in again after too many wrong tries. Fixed to the super admin, not a permission.
     */
    public function unlockSignIn(Request $request, User $user, AuthAttemptLimiter $limiter)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        abort_if($user->is_system, 404, 'User not found');

        $limiter->unlock($user);
        $this->systemLogService->recordForSubject(SystemLogAction::USER_SIGN_IN_UNLOCKED, $user);

        return $this->showMessage(__('messages.user.sign_in_unlocked'));
    }

    /**
     * Bulk activate users and email random passwords.
     */
    public function bulkActivate(BulkActivateUsersRequest $request)
    {
        $this->authorize('bulkActivate', User::class);
        $result = $this->userService->bulkActivate($request->validated('user_ids'));

        return $this->responseData([
            ...$result,
            'message' => 'Bulk activation completed',
        ]);
    }

    /**
     * List technicians following existing list/scoping rules.
     *
     * Rules:
     * - Active technicians only.
     * - If ?site_id= is provided: filter technicians by that site.
     * - Else, if auth user has current_site_id: use that as site filter.
     * - Else, if auth is super admin: list all technicians (no site filter).
     * - Else (non-admin, no site context): return empty result.
     * - Admin + Supervisor: only technicians in their own department(s).
     * - Optional ?department_id= / ?work_order_id= further narrow.
     */
    public function technicians(Request $request)
    {
        $authUser = $request->user();

        $explicitSiteId = $request->input('site_id');
        $siteId = $explicitSiteId ?? $authUser->current_site_id;
        $forcedDepartmentIds = [];

        if ($request->filled('work_order_id')) {
            $workOrder = \App\Models\WorkOrder::query()->find((int) $request->input('work_order_id'));
            if (! $workOrder) {
                return UserResource::collection(collect([]));
            }
            Gate::authorize('access-site', (int) $workOrder->site_id);
            $forcedDepartmentIds = CorrectiveAssignableTechnicians::departmentIdsForWorkOrder($workOrder);
            $siteId = $siteId ?: $workOrder->site_id;
        }

        if (! $siteId) {
            if (! $authUser->isSuperAdmin()) {
                return UserResource::collection(collect([]));
            }

            // Super admin with no site context: active technicians only (no department scope unless requested).
            $query = User::query()
                ->where('users.status', UserStatusEnum::ACTIVE)
                ->whereHas('roles', fn ($q) => $q->where('name', UserRoleEnum::TECHNICIAN))
                ->with(['site', 'assignedSites', 'assignedDepartments', 'department', 'roles', 'currentSiteById.company']);

            if ($request->filled('department_id')) {
                $departmentId = (int) $request->input('department_id');
                $query->where(function ($deptQuery) use ($departmentId) {
                    $deptQuery->where('users.department_id', $departmentId)
                        ->orWhereHas('assignedDepartments', fn ($q) => $q->where('departments.id', $departmentId));
                });
            }

            return UserResource::collection($query->orderByDesc('created_at')->get());
        }

        Gate::authorize('access-site', (int) $siteId);

        $requestedDepartmentId = $request->filled('department_id')
            ? (int) $request->input('department_id')
            : null;

        $technicians = CorrectiveAssignableTechnicians::query(
            $authUser,
            (int) $siteId,
            $forcedDepartmentIds,
            $requestedDepartmentId
        )
            ->with(['site', 'assignedSites', 'assignedDepartments', 'department', 'roles', 'currentSiteById.company'])
            ->orderByDesc('created_at')
            ->get();

        return UserResource::collection($technicians);
    }

    /**
     * P1-26: the hidden System account is never shown or managed here, even by a super admin.
     */
    private function findListedUser(string $id): ?User
    {
        $user = $this->userService->findFirst(['id' => $id], null, true);

        return $user && ! $user->is_system ? $user : null;
    }
}
