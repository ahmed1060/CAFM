<?php

namespace App\Http\Controllers\Website\Auth;

use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Website\Auth\ChangePasswordRequest;
use App\Http\Requests\Website\Auth\ForgotPasswordRequest;
use App\Http\Requests\Website\Auth\LoginRequest;
use App\Http\Requests\Website\Auth\RegisterRequest;
use App\Http\Requests\Website\Auth\ResetPasswordRequest;
use App\Http\Requests\Website\Auth\RevokeSessionRequest;
use App\Http\Requests\Website\Auth\StoreDeviceTokenRequest;
use App\Http\Requests\Website\Auth\UpdateCurrentSiteRequest;
use App\Http\Requests\Website\Auth\UpdateProfileRequest;
use App\Http\Requests\Website\Auth\VerifyForgotPasswordOtpRequest;
use App\Http\Requests\Website\Auth\VerifyTwoFactorRequest;
use App\Http\Resources\Website\SiteForRegistrationResource;
use App\Http\Resources\Website\UserResource;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\ApiTokenLifetime;
use App\Services\AuthService;
use App\Services\DeviceTokenService;
use App\Services\SiteService;
use App\Services\TwoFactorAuthentication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Auth controller constructor.
     *
     * @param  \App\Services\AuthService $authService
     * @param  \App\Services\SiteService $siteService
     */
    public function __construct(
        private AuthService $authService,
        private SiteService $siteService,
        private DeviceTokenService $deviceTokenService,
        private TwoFactorAuthentication $twoFactor,
    ) {
    }

    /**
     * List sites for registration (Select Site step). Public, no auth required.
     * Returns active sites with id, name, city, address, admin_name for the registration flow.
     */
    public function sitesForRegistration()
    {
        $sites = $this->siteService->listForRegistration();

        return SiteForRegistrationResource::collection($sites);

    }

    /**
     * Login user and return token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $result = $this->authService->login($credentials['email'], $credentials['password'], $request->boolean('remember'));

        if (($result['token'] ?? null) === null) {
            $reason = $result['login_reason'] ?? null;

            return match ($reason) {
                'site_inactive' => $this->showMessage('Your assigned site is currently inactive. Please contact your administrator.', 403),
                'site_not_set' => $this->showMessage('Current site not set. Please select a site.', 422),
                default => $this->showMessage('Your account is not active. Please contact your administrator.', 403),
            };
        }

        $pending = $result['two_factor_required'];

        return $this->loginResponse($request, $pending ? $result['user']->refresh() : $result['user'], $result['token'], $pending);
    }

    public function sendTwoFactorCode(Request $request): JsonResponse
    {
        $this->twoFactor->resend($request->user());

        return $this->responseData(['message' => 'Verification code sent.']);
    }

    public function verifyTwoFactorCode(VerifyTwoFactorRequest $request): JsonResponse
    {
        $user = $request->user();
        $token = $this->twoFactor->exchange($user, $request->validated()['code']);

        if ($token === null) {
            return $this->showMessage('Invalid or expired code.', 422);
        }

        return $this->loginResponse($request, $user->refresh(), $token, false);
    }

    private function loginResponse(Request $request, User $user, string $token, bool $pending): JsonResponse
    {
        $fcmToken = $request->header('X-FCM-Token');
        if (! $pending && $fcmToken) {
            $this->authService->recordLoginDevice($user, $fcmToken);
            $this->deviceTokenService->registerToken($user, $fcmToken, $request->header('X-Platform'), $request->header('X-Device-Name'));
        }

        return $this->responseData([
            'user' => UserResource::make($user->load('site', 'currentSiteById.company', 'roles')),
            'token' => $token,
            'two_factor_required' => $pending,
            'message' => $pending ? 'Check your email for a verification code.' : 'Login successful',
        ]);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return $this->showMessage('Unauthenticated.', 401);
        }

        $data = $request->validated();
        if (! Hash::check((string) $data['current_password'], (string) $user->password)) {
            return $this->showMessage('Current password is incorrect.', 422);
        }

        $user->password = (string) $data['password'];
        $user->save();

        return $this->responseData([
            'message' => 'Password changed successfully.',
        ]);
    }

    /**
     * Step 1 — Send a 6-digit OTP to the given email for password reset.
     * Always returns 200 (prevents user enumeration).
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->authService->sendForgotPasswordResetLink($request->validated()['email']);

        return $this->responseData([
            'message' => 'If that email is registered, a password reset link has been sent.',
        ]);
    }

    /**
     * Step 2 — Verify the OTP and receive a short-lived reset token (valid 15 min).
     */
    public function verifyForgotPasswordOtp(VerifyForgotPasswordOtpRequest $request): JsonResponse
    {
        $data = $request->validated();

        $resetToken = $this->authService->verifyForgotPasswordOtp($data['email'], $data['otp']);

        if (! $resetToken) {
            return $this->showMessage('Invalid or expired code.', 422);
        }

        return $this->responseData([
            'reset_token' => $resetToken,
            'message' => 'Code verified. Use the reset_token to set your new password.',
        ]);
    }

    /**
     * Send reset link (email only) or set a new password (email + reset token + password).
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (! isset($data['reset_token'])) {
            $this->authService->sendForgotPasswordResetLink($data['email']);

            return $this->responseData([
                'message' => 'If that email is registered, a password reset link has been sent.',
            ]);
        }

        $ok = $this->authService->resetPasswordWithToken(
            $data['email'],
            $data['reset_token'],
            $data['password']
        );

        if (! $ok) {
            return $this->showMessage('Invalid or expired reset token.', 422);
        }

        return $this->responseData([
            'message' => 'Password reset successfully. You can now log in with your new password.',
        ]);
    }

    /**
     * Register a new user.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->authService->register($data);

        return $this->responseData([
            'user' => UserResource::make($result['user']->load('site', 'currentSiteById', 'roles')),
            'message' => 'Welcome to '.config('app.name').'. Your registration was received; your account is under review.',
        ], 201);
    }

    /**
     * Get authenticated user.
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load('site', 'currentSiteById.company', 'roles', 'permissions');

        $payload = [
            'data' => UserResource::make($user),
        ];

        if ($user->hasRole(UserRoleEnum::TECHNICIAN)) {
            $payload['technician_dashboard'] = $this->buildTechnicianDashboard($request);
        }

        return $this->responseData($payload);
    }

    /**
     * Get authentication/security overview for the mobile security screen.
     */
    public function securityOverview(Request $request): JsonResponse
    {
        $user = $request->user()->load('site', 'currentSiteById.company', 'roles', 'permissions');
        $currentTokenId = $user->currentAccessToken()?->id;

        $expiration = (int) config('sanctum.expiration');
        $sessions = $user->tokens()
            // P1-14: list only sessions that still work.
            ->when($expiration > 0, fn ($query) => $query->where('created_at', '>', now()->subMinutes($expiration)))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByRaw('COALESCE(last_used_at, created_at) DESC')
            ->get(['id', 'name', 'last_used_at', 'created_at', 'expires_at'])
            ->filter(fn ($token) => ApiTokenLifetime::withinLifetime($token))
            ->values()
            ->map(function ($token) use ($currentTokenId) {
                return [
                    'token_id' => $token->id,
                    'device_name' => $token->name ?: 'Unknown device',
                    'last_active_at' => ($token->last_used_at ?? $token->created_at)?->toISOString(),
                    'is_current' => (int) $token->id === (int) $currentTokenId,
                ];
            })
            ->values();

        return $this->responseData([
            'two_factor' => [
                'enabled' => (bool) ($user->currentSiteById?->company?->two_factor_required ?? false),
                'verified' => (bool) ($user->two_factor_verified_at !== null),
            ],
            'account_credentials' => [
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            'active_sessions' => $sessions,
            'profile' => UserResource::make($user),
        ]);
    }

    /**
     * Update authenticated user profile fields.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (array_key_exists('name', $data)) {
            $nameParts = $this->splitProfileName($data['name']);
            $user->first_name = $nameParts['first_name'];
            $user->middle_name = $nameParts['middle_name'];
            $user->last_name = $nameParts['last_name'];
        }

        if (array_key_exists('email', $data)) {
            $user->email = $data['email'];
        }

        if (array_key_exists('phone', $data)) {
            $user->phone = $data['phone'];
        }

        $user->save();

        $user->load('site', 'currentSiteById.company', 'roles', 'permissions');

        return $this->responseData([
            'data' => UserResource::make($user),
            'message' => 'Profile updated successfully.',
        ]);
    }

    /**
     * Technician dashboard stats (mobile).
     *
     * Uses the same "this_month" calculations as work-orders/my-assigned/performance
     * and adds a new "in_progress" card.
     *
     * @return array<string, mixed>
     */
    private function buildTechnicianDashboard(Request $request): array
    {
        $user = $request->user();
        $userId = $user->id;

        $baseQuery = WorkOrder::query()->where('assigned_to', $userId);

        // Apply same site scoping behavior used across dashboard endpoints.
        $requestSiteId = $request->input('site_id');
        if ($user->isSuperAdmin()) {
            if ($requestSiteId !== null && $requestSiteId !== '') {
                $baseQuery->where('site_id', (int) $requestSiteId);
            }
        } else {
            if ($requestSiteId !== null && $requestSiteId !== '' && $user->hasAccessToSite((int) $requestSiteId)) {
                $baseQuery->where('site_id', (int) $requestSiteId);
            } elseif ($user->current_site_id !== null) {
                $baseQuery->where('site_id', $user->current_site_id);
            }
        }

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $thisMonthBase = (clone $baseQuery)
            ->whereBetween('created_at', [$monthStart . ' 00:00:00', $monthEnd . ' 23:59:59']);

        $totalTasks = (clone $thisMonthBase)->count();
        $completedCount = (clone $thisMonthBase)
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->count();

        $avgMinutes = (clone $thisMonthBase)
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->where(function ($q) {
                $q->whereNotNull('completed_at')->orWhereNotNull('closed_at');
            })
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, COALESCE(started_at, responded_at, created_at), COALESCE(closed_at, completed_at))) as avg_minutes')
            ->value('avg_minutes');

        $avgHours = $avgMinutes !== null ? round(((float) $avgMinutes) / 60, 1) : 0.0;

        $inProgressCount = (clone $baseQuery)
            ->where('status', WorkOrderStatusEnum::IN_PROGRESS)
            ->count();

        return [
            'this_month' => [
                'total_tasks' => $totalTasks,
                'completed' => $completedCount,
                'avg_time_hours' => $avgHours,
                'in_progress' => $inProgressCount,
            ],
        ];
    }

    /**
     * Set current site for non-admin (for list/create scope). Admin may set for convenience or leave null.
     */
    public function updateCurrentSite(UpdateCurrentSiteRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->current_site_id = $request->validated()['current_site_id'];
        $user->save();

        $user->load('site', 'currentSiteById', 'roles');

        return $this->responseData([
            'data' => UserResource::make($user),
            'message' => 'Current site updated.',
        ]);
    }

    /**
     * Logout user.
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return $this->showMessage('Logout successful');
    }

    /**
     * Soft-delete the authenticated user's account and revoke all sessions.
     */
    public function deleteAccount(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return $this->showMessage('Unauthenticated.', 401);
        }

        $this->authService->deleteAccount($user);

        return $this->responseData([
            'success' => true,
            'message' => 'Your account has been deleted',
        ]);
    }

    /**
     * Register or update a device token for the authenticated user.
     */
    public function registerDeviceToken(StoreDeviceTokenRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $this->deviceTokenService->registerToken(
            $user,
            $data['token'],
            $data['platform'] ?? null,
            $data['device_name'] ?? null
        );

        return $this->showMessage('Device token registered successfully.');
    }

    /**
     * Remove a device token for the authenticated user.
     */
    public function removeDeviceToken(StoreDeviceTokenRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $this->deviceTokenService->removeToken($user, $data['token']);

        return $this->showMessage('Device token removed successfully.');
    }

    /**
     * Revoke a specific session token for the authenticated user.
     */
    public function revokeSession(RevokeSessionRequest $request): JsonResponse
    {
        $user = $request->user();
        $tokenId = (int) $request->validated()['token_id'];

        /** @var PersonalAccessToken|null $token */
        $token = $user->tokens()->where('id', $tokenId)->first();
        if (! $token) {
            return $this->showMessage('Session not found.', 404);
        }

        $token->delete();

        return $this->responseData([
            'message' => 'Session revoked successfully.',
        ]);
    }

    /**
     * Split a display name into first, middle and last name parts.
     *
     * @return array{first_name: string, middle_name: ?string, last_name: ?string}
     */
    private function splitProfileName(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $parts = array_values(array_filter($parts, fn ($part) => $part !== ''));

        $firstName = $parts[0] ?? '';
        $lastName = count($parts) > 1 ? array_pop($parts) : null;
        $middleName = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : null;

        return [
            'first_name' => $firstName,
            'middle_name' => $middleName ?: null,
            'last_name' => $lastName ?: null,
        ];
    }
}
