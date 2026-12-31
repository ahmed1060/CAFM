<?php

namespace App\Services;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Events\NotificationEvent;
use App\Mail\AccountActivatedMail;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Support\Audit\AuditTrail;
use App\Support\ExtraPermissions;
use App\Traits\HandlesUserSiteAssignment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class UserService extends BaseService
{
    use HandlesUserSiteAssignment;

    /** How long the "set a new password" link in the activation email works (3 days). */
    public const ACTIVATION_LINK_MINUTES = 4320;

    /**
     * User service constructor.
     *
     * @param  \App\Repositories\UserRepository $userRepository
     */
    public function __construct(
        private UserRepository $userRepository,
        private CompanyQuotaService $companyQuotaService,
        private PasswordSetupLink $passwordSetupLink,
    ) {
        parent::__construct($userRepository);
    }

    /**
     * Create a new user with role assignment.
     *
     * Site assignment rules by role:
     * - admin       : company_id required → all sites under that company are synced
     * - supervisor / site_manager / technician / client_user : site_ids array (≥1) synced
     * - super_admin               : no site required
     *
     * @param array $data
     * @param string|null $roleName
     * @return \App\Models\User
     */
    public function createUser(array $data, ?string $roleName = null)
    {
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        // Extract site-assignment fields before persisting the user row
        $siteIds = array_map('intval', $data['site_ids'] ?? []);
        $companyId = isset($data['company_id']) ? (int) $data['company_id'] : null;
        $departmentIds = $this->extractDepartmentIdsFromPayload($data);
        unset($data['site_ids'], $data['company_id'], $data['department_ids']);

        if ($departmentIds !== null) {
            $data['department_id'] = $departmentIds[0] ?? null;
        }

        if (isset($data['status'])) {
            $data['status'] = $data['status'] ?? UserStatusEnum::INACTIVE;
        }

        // P1-25 (BE-04): the user row, role, sites and departments are saved together or not at all
        // (a quota or department error no longer leaves a half-made user behind).
        $user = DB::transaction(function () use ($roleName, $companyId, $data, $siteIds, $departmentIds) {
            if ($roleName === UserRoleEnum::ADMIN && $companyId) {
                Company::withTrashed()->lockForUpdate()->findOrFail($companyId);
                $data['company_id'] = $companyId;
                $user = $this->persistNewUser($data, $roleName, $this->companySiteIds($companyId));
            } else {
                $user = $this->persistNewUser($data, $roleName, $siteIds);
            }

            if ($departmentIds !== null) {
                $this->assignDepartments($user, $departmentIds);
            }

            return $user;
        });

        if ($user->email && auth()->check()) {
            // IC-23: someone who works on the app only is not sent to the web.
            $where = $user->web_access
                ? ['en' => 'Sign in to get started: '.$this->frontendLoginUrl(), 'ar' => 'سجّل الدخول للبدء: '.$this->frontendLoginUrl()]
                : ['en' => 'Sign in from the mobile app to get started.', 'ar' => 'سجّل الدخول من تطبيق الموبايل للبدء.'];
            event(new NotificationEvent(
                receiver: $user,
                sender: auth()->user(),
                title: ['en' => 'Welcome to '.config('app.name'), 'ar' => 'مرحبًا بك في '.config('app.name')],
                content: [
                    'en' => 'Your account has been created. '.$where['en'],
                    'ar' => 'تم إنشاء حسابك. '.$where['ar'],
                ],
                reference: $user,
                sendEmail: true
            ));
        }

        return $user;
    }

    private function persistNewUser(array $data, ?string $roleName, array $siteIds): User
    {
        // Quota check: use the first resolved site's company
        if (! empty($siteIds)) {
            $site = Site::query()->find($siteIds[0]);
            if ($site?->company) {
                $this->companyQuotaService->assertCanAddUserToCompany($site->company);
            }
        }

        // Auto-generate employee_id for non-client roles when not provided
        if ($roleName !== UserRoleEnum::CLIENT_USER && empty($data['employee_id'])) {
            $data['employee_id'] = User::generateNextEmployeeId();
        }

        // Retry on duplicate employee_id in the unlikely event of a concurrent insert race
        $attempts = 0;
        do {
            try {
                $user = $this->create($data);

                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempts++ >= 3 || ! isset($data['employee_id']) || ! str_starts_with($data['employee_id'], 'EMP-')) {
                    throw $e;
                }
                $data['employee_id'] = User::generateNextEmployeeId();
            }
        } while (true);

        if ($roleName) {
            $user->assignRole($roleName);
        }

        // Sync site memberships; assignSites also keeps current_site_id consistent
        if (! empty($siteIds)) {
            $this->assignSites($user, $siteIds);
        }

        return $user;
    }

    private function companySiteIds(int $companyId): array
    {
        return Site::where('company_id', $companyId)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Absolute URL of the web app login screen (for welcome emails).
     */
    private function frontendLoginUrl(): string
    {
        $base = rtrim((string) config('app.frontend_url'), '/');
        $path = (string) config('app.frontend_login_path', '/login');
        if ($path === '') {
            return $base;
        }

        return $base.'/'.ltrim($path, '/');
    }

    /**
     * List users with custom filtering.
     * Supports filtering by site_id, department_id, status, active, role
     * and searching by first_name, middle_name, last_name, email.
     *
     * @return Collection|LengthAwarePaginator|array
     */
    public function index()
    {
        return $this->userRepository->list(
            // P1-39 (PERF-02d): roles.permissions too, so each row's permission list needs no query.
            withRelations: ['site', 'assignedSites', 'assignedDepartments', 'department', 'roles.permissions', 'permissions'],
            callback: function ($query) {
                $query->where(function ($searchQuery) {
                    // Exact match filters
                    if (request('site_id')) {
                        $searchQuery->whereHas('assignedSites', function ($q) {
                            $q->where('sites.id', request('site_id'));
                        });
                    }

                    if (request('department_id')) {
                        $departmentId = (int) request('department_id');
                        $searchQuery->where(function ($deptQuery) use ($departmentId) {
                            $deptQuery->where('department_id', $departmentId)
                                ->orWhereHas('assignedDepartments', function ($q) use ($departmentId) {
                                    $q->where('departments.id', $departmentId);
                                });
                        });
                    }

                    if (request('status')) {
                        $searchQuery->where('status', request('status'));
                    }

                    // LIKE search filters
                    if (request('first_name')) {
                        $searchQuery->where('first_name', 'LIKE', '%' . request('first_name') . '%');
                    }

                    if (request('middle_name')) {
                        $searchQuery->where('middle_name', 'LIKE', '%' . request('middle_name') . '%');
                    }

                    if (request('last_name')) {
                        $searchQuery->where('last_name', 'LIKE', '%' . request('last_name') . '%');
                    }

                    if (request('email')) {
                        $searchQuery->where('email', 'LIKE', '%' . request('email') . '%');
                    }

                    // Role filtering (via relationship)
                    if (request('role')) {
                        $searchQuery->whereHas('roles', function ($q) {
                            $q->where('name', request('role'));
                        });
                    }
                });
            }
        );
    }

    /**
     * Update user with optional role assignment.
     *
     * Site assignment sync rules (only applied when site_ids or company_id is present):
     * - admin           : company_id provided → re-sync to all sites under that company
     * - supervisor / site_manager / technician / client_user : site_ids array synced (array-diff: removed IDs are detached)
     *
     * When a user is removed from a site where they were the site_manager_id, that
     * manager reference is automatically cleared.
     *
     * @param \App\Models\User $user
     * @param array $data
     * @param string|null $roleName
     * @return \App\Models\User
     */
    public function updateUser($user, array $data, ?string $roleName = null)
    {
        $oldStatus = $user->status;
        $wasTechnician = $user->hasRole(UserRoleEnum::TECHNICIAN);

        // Extract site-assignment fields; null means "not provided, leave unchanged"
        $siteIds = array_key_exists('site_ids', $data) ? array_map('intval', (array) $data['site_ids']) : null;
        $companyId = isset($data['company_id']) ? (int) $data['company_id'] : null;
        $departmentIds = $this->extractDepartmentIdsFromPayload($data);
        unset($data['site_ids'], $data['company_id'], $data['department_ids']);

        if ($departmentIds !== null) {
            $data['department_id'] = $departmentIds[0] ?? null;
        }

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $effectiveRole = $roleName ?? $user->getRoleNames()->first();
        if ($effectiveRole !== UserRoleEnum::ADMIN && $roleName !== null) {
            $data['company_id'] = null;
        }

        // Auto-generate employee_id for non-client roles when missing
        if ($roleName !== UserRoleEnum::CLIENT_USER && empty($data['employee_id']) && empty($user->employee_id)) {
            $data['employee_id'] = User::generateNextEmployeeId();
        }

        if ($effectiveRole === UserRoleEnum::ADMIN && $companyId !== null) {
            $user = DB::transaction(function () use ($user, $companyId, $data, $roleName) {
                Company::withTrashed()->lockForUpdate()->findOrFail($companyId);
                $data['company_id'] = $companyId;
                $user = $this->updateUserAttributesAndRole($user, $data, $roleName);
                $companySiteIds = $this->companySiteIds($companyId);
                $this->clearStaleSiteManagerReferences($user, $companySiteIds);
                if ($companySiteIds === []) {
                    $this->detachRelation($user, 'assignedSites');
                }

                return $this->assignSites($user, $companySiteIds);
            });
            $siteIds = null;
        } else {
            $user = $this->updateUserAttributesAndRole($user, $data, $roleName);
        }

        if ($siteIds !== null) {
            if (! empty($siteIds)) {
                $this->clearStaleSiteManagerReferences($user, $siteIds);
                $this->assignSites($user, $siteIds);
            }
        }

        if ($departmentIds !== null) {
            $this->assignDepartments($user, $departmentIds);
        }

        // P1-34 (INT-09): someone who can no longer work their orders hands them back to the queue.
        if ($wasTechnician && $roleName !== null && $roleName !== UserRoleEnum::TECHNICIAN) {
            app(WorkOrderService::class)->returnAssignedOrdersToQueue($user, null, 'technician_role_changed', auth()->user());
        } elseif ((int) $user->status !== UserStatusEnum::ACTIVE && (int) $oldStatus === UserStatusEnum::ACTIVE) {
            app(WorkOrderService::class)->returnAssignedOrdersToQueue($user, null, 'technician_not_active', auth()->user());
        }

        if (array_key_exists('status', $data) && $oldStatus !== $user->status) {
            [$statusLabel, $statusTextAr] = match ($user->status) {
                UserStatusEnum::ACTIVE => ['activated', 'تم تفعيل حسابك'],
                UserStatusEnum::INACTIVE => ['deactivated', 'تم إلغاء تفعيل حسابك'],
                UserStatusEnum::SUSPENDED => ['suspended', 'تم تعليق حسابك'],
                default => ['updated', 'تم تحديث حالة حسابك'],
            };

            if ($user->email) {
                event(new NotificationEvent(
                    receiver: $user,
                    sender: auth()->user() ?? $user,
                    title: ['en' => 'Your account status was ' . $statusLabel, 'ar' => $statusTextAr],
                    content: [
                        'en' => 'Your account status has been changed to ' . $statusLabel . '.',
                        'ar' => $statusTextAr . '.',
                    ],
                    reference: $user,
                    sendEmail: true
                ));
            }
        }

        return $user;
    }

    private function updateUserAttributesAndRole(User $user, array $data, ?string $roleName): User
    {
        $user = $this->update($user, $data);

        if ($roleName) {
            // CC-50: what was added to the old role does not follow the person to the new one.
            if ($user->getRoleNames()->all() !== [$roleName]) {
                ExtraPermissions::set($user, [], null);
            }
            app(AuditTrail::class)->links(
                $user,
                'roles',
                fn () => $user->roles()->pluck('name')->all(),
                fn () => $user->syncRoles([$roleName]),
            );
        }

        return $user;
    }

    /**
     * For every site the user is currently the site_manager of, clear that reference
     * if the site is no longer in the new allowed set.
     *
     * @param \App\Models\User $user
     * @param int[] $newSiteIds  The incoming site IDs that will remain assigned
     */
    private function clearStaleSiteManagerReferences(User $user, array $newSiteIds): void
    {
        Site::where('site_manager_id', $user->id)
            ->whereNotIn('id', $newSiteIds)
            ->get()
            ->each(fn (Site $site) => $site->update(['site_manager_id' => null]));
    }

    /**
     * Assign multiple sites to a user (for Site Manager and Supervisor roles).
     *
     * @param \App\Models\User $user
     * @param array $siteIds
     * @return \App\Models\User
     */
    public function assignSites($user, array $siteIds)
    {
        $user->loadMissing('assignedSites');
        $this->companyQuotaService->assertAssignSitesDoesNotExceedUserQuotas($user, $siteIds);
        $sitesBefore = $user->assignedSites->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Sync sites to user via site_memberships pivot table
        $this->syncRelations($user, 'assignedSites', $siteIds);

        $user = $user->fresh(['assignedSites', 'site']);

        // Sync current_site_id against site_memberships only (not getAllowedSiteIds(), which
        // also injects stale current_site_id and would block updates after site_ids change).
        $membershipSiteIds = $user->assignedSites
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        // P1-34 (INT-09): open orders at sites the user just left go back to the queue.
        $leftSiteIds = array_values(array_diff($sitesBefore, $membershipSiteIds));
        if ($leftSiteIds !== []) {
            app(WorkOrderService::class)->returnAssignedOrdersToQueue($user, $leftSiteIds, 'technician_left_site', auth()->user());
        }

        if ($membershipSiteIds === []) {
            if ($user->current_site_id !== null) {
                $user->current_site_id = null;
                $user->save();
            }

            return $user;
        }

        $currentSiteId = $user->current_site_id !== null ? (int) $user->current_site_id : null;
        $currentIsValid = $currentSiteId !== null && in_array($currentSiteId, $membershipSiteIds, true);

        // Always keep a valid current_site_id when the user has memberships.
        // Previously multi-site users were left with null, which broke current.site middleware.
        if (! $currentIsValid) {
            $user->current_site_id = $membershipSiteIds[0];
            $user->save();
        }

        return $user;
    }

    /**
     * Assign multiple departments to a user (syncs department_user pivot).
     * Also keeps users.department_id as the first assigned department for backward compatibility.
     *
     * @param  \App\Models\User  $user
     * @param  int[]  $departmentIds
     * @return \App\Models\User
     */
    public function assignDepartments($user, array $departmentIds)
    {
        $departmentIds = array_values(array_unique(array_map('intval', $departmentIds)));

        // P1-29 (DB-09 pattern): an empty list really clears the departments.
        $this->replaceRelations($user, 'assignedDepartments', $departmentIds);

        $primaryDepartmentId = $departmentIds[0] ?? null;
        if ((int) ($user->department_id ?? 0) !== (int) ($primaryDepartmentId ?? 0)) {
            $user->department_id = $primaryDepartmentId;
            $user->save();
        }

        return $user->fresh(['assignedDepartments', 'department']);
    }

    /**
     * Resolve department_ids from request payload.
     * Prefers department_ids when present; otherwise wraps legacy department_id when that key is present.
     * Returns null when neither key was provided (leave unchanged on update).
     *
     * @return int[]|null
     */
    private function extractDepartmentIdsFromPayload(array &$data): ?array
    {
        if (array_key_exists('department_ids', $data)) {
            return array_values(array_unique(array_map('intval', (array) ($data['department_ids'] ?? []))));
        }

        if (array_key_exists('department_id', $data)) {
            return $data['department_id'] !== null && $data['department_id'] !== ''
                ? [(int) $data['department_id']]
                : [];
        }

        return null;
    }

    /**
     * P1-34 (INT-09): a deleted user's open work orders go back to the queue first.
     */
    public function delete($model, bool $force_delete = false)
    {
        DB::transaction(function () use ($model, $force_delete) {
            app(WorkOrderService::class)->returnAssignedOrdersToQueue($model, null, 'technician_deleted', auth()->user());
            parent::delete($model, $force_delete);
        });
    }

    /**
     * Remove a site assignment from a user.
     *
     * @param \App\Models\User $user
     * @param int $siteId
     * @return \App\Models\User
     */
    public function removeSite($user, int $siteId)
    {
        // Detach specific site from user
        $user->assignedSites()->detach($siteId);

        // P1-34 (INT-09): a user whose current site was this one moves to another of their
        // sites; only a user with no sites left has none.
        if ((int) $user->current_site_id === $siteId) {
            $user->current_site_id = $user->assignedSites()
                ->orderBy('sites.id')
                ->value('sites.id');
            $user->save();
        }

        app(WorkOrderService::class)->returnAssignedOrdersToQueue($user, [$siteId], 'technician_left_site', auth()->user());

        // Also check if user is the site manager and remove them
        $site = Site::find($siteId);
        if ($site && $site->site_manager_id === $user->id) {
            $site->update(['site_manager_id' => null]);
        }

        return $user->fresh(['assignedSites']);
    }

    /**
     * Get all sites a user has access to (via site_id or site_memberships).
     *
     * @param \App\Models\User $user
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUserSites($user)
    {
        return $user->getAllSites();
    }

    /**
     * Bulk activate users: set ACTIVE and email a sign-in link plus a link to set a new password.
     *
     * @param  array<int, int>  $userIds
     * @return array{activated: array<int, array{id: int, email: string}>, skipped: array<int, array{id: int, reason: string}>, failed: array<int, array{id: int, reason: string}>}
     */
    public function bulkActivate(array $userIds): array
    {
        $activated = [];
        $skipped = [];
        $failed = [];
        $loginUrl = $this->frontendLoginUrl();

        foreach (array_unique(array_map('intval', $userIds)) as $userId) {
            $user = User::query()->find($userId);

            if (! $user) {
                $failed[] = ['id' => $userId, 'reason' => 'not_found'];

                continue;
            }

            if ((int) $user->status === UserStatusEnum::ACTIVE) {
                $skipped[] = ['id' => $userId, 'reason' => 'already_active'];

                continue;
            }

            if (empty($user->email)) {
                $skipped[] = ['id' => $userId, 'reason' => 'no_email'];

                continue;
            }

            try {
                // SEC-17: the user keeps the password they chose. The email carries a link to set
                // a new one (single use, ACTIVATION_LINK_MINUTES), never a password.
                $setPasswordUrl = DB::transaction(function () use ($user) {
                    $user->forceFill(['status' => UserStatusEnum::ACTIVE])->save();

                    return $this->passwordSetupLink->issue($user, self::ACTIVATION_LINK_MINUTES);
                });

                try {
                    Mail::to($user->email)->queue(new AccountActivatedMail($user, $setPasswordUrl, $loginUrl));
                } catch (\Throwable $e) {
                    $failed[] = ['id' => $userId, 'reason' => 'mail_failed'];

                    continue;
                }

                $activated[] = ['id' => $userId, 'email' => $user->email];
            } catch (\Throwable $e) {
                $failed[] = ['id' => $userId, 'reason' => 'error'];
            }
        }

        return [
            'activated' => $activated,
            'skipped' => $skipped,
            'failed' => $failed,
        ];
    }
}
