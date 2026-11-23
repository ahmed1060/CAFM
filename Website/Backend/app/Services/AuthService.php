<?php

namespace App\Services;

use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Events\NotificationEvent;
use App\Http\Middleware\ValidateLicenseKey;
use App\Mail\ForgotPasswordOtpMail;
use App\Mail\ForgotPasswordResetLinkMail;
use App\Mail\TwoFactorOtpMail;
use App\Models\DeviceToken;
use App\Models\Site;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Traits\HandlesUserSiteAssignment;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthService extends BaseService
{
    /**
     * Auth service constructor.
     *
     * @param  \App\Repositories\UserRepository $userRepository
     */
    use HandlesUserSiteAssignment;

    public function __construct(
        private UserRepository $userRepository,
        private CompanyQuotaService $companyQuotaService
    ) {
        parent::__construct($userRepository);
    }

    /**
     * Authenticate user and generate token.
     *
     * @param string $email
     * @param string $password
     * @param string|null $fcmToken
     * @return array
     * @throws ValidationException
     */
    public function login(string $email, string $password, ?string $fcmToken = null): array
    {
        /** @var User|null $user */
        $user = $this->userRepository->findByColumnName('email', $email);

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // If user is not active, return user with null token (no exception)
        if ($user->status !== UserStatusEnum::ACTIVE) {

            return [
                'user' => $user,
                'token' => null,
                'login_reason' => 'account_inactive',
            ];
        }

        // Super admin and company admin are not bound to a specific site — skip site checks.
        if (! $user->isSuperAdmin() && ! $user->isCompanyAdmin()) {
            if ($user->current_site_id === null) {
                return [
                    'user' => $user,
                    'token' => null,
                    'login_reason' => 'site_not_set',
                ];
            }

            $site = Site::query()->find($user->current_site_id);
            $pendingOnboarding = $site && (int) $site->status === SiteStatusEnum::PENDING_ONBOARDING;
            $siteManager = $user->hasRole(UserRoleEnum::SITE_MANAGER);
            if (! $site || ($pendingOnboarding && ! $siteManager)) {
                return [
                    'user' => $user,
                    'token' => null,
                    'login_reason' => 'site_inactive',
                ];
            }
        }

        // Store FCM token if provided for active users
        if ($fcmToken) {
            $user->fcm_token = $fcmToken;
            $user->fcm_token_last_used_at = now();
            $user->save();
        }

        $twoFactorRequired = $this->isTwoFactorRequiredForUser($user);
        // Reset 2FA state on each login.
        // If 2FA is not required (e.g. super_admin), mark as verified and clear any stale OTP.
        $user->forceFill([
            'two_factor_verified_at' => $twoFactorRequired ? null : now(),
            'two_factor_otp_code' => null,
            'two_factor_otp_expires_at' => null,
        ])->save();

        $token = $user->createToken('auth-token', [ValidateLicenseKey::LICENSED_ABILITY])->plainTextToken;

        if ($twoFactorRequired) {
            $this->sendTwoFactorCode($user);
        }

        return [
            'user' => $user,
            'token' => $token,
            'two_factor_required' => $twoFactorRequired,
        ];
    }

    private function isTwoFactorRequiredForUser(User $user): bool
    {
        // Exempt roles.
        if ($user->hasRole(\App\Enums\UserRoleEnum::TECHNICIAN) || $user->hasRole(\App\Enums\UserRoleEnum::CLIENT_USER)) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return false;
        }

        if (! $user->current_site_id) {
            return false;
        }

        $site = Site::query()->with('company')->find((int) $user->current_site_id);
        $company = $site?->company;

        return (bool) ($company?->two_factor_required);
    }

    public function sendTwoFactorCode(User $user): void
    {
        if (! $this->isTwoFactorRequiredForUser($user)) {
            return;
        }

        if (! $user->email) {
            return;
        }

        $code = (string) random_int(100000, 999999);
        $user->forceFill([
            'two_factor_otp_code' => Hash::make($code),
            'two_factor_otp_expires_at' => now()->addMinutes(10),
        ])->save();

        Mail::to($user->email)->queue(new TwoFactorOtpMail($user, $code));
    }

    public function verifyTwoFactorCode(User $user, string $code): bool
    {
        if (! $this->isTwoFactorRequiredForUser($user)) {
            $user->forceFill([
                'two_factor_verified_at' => now(),
                'two_factor_otp_code' => null,
                'two_factor_otp_expires_at' => null,
            ])->save();

            return true;
        }

        if (! $user->two_factor_otp_code || ! $user->two_factor_otp_expires_at) {
            return false;
        }

        if (now()->gt($user->two_factor_otp_expires_at)) {
            return false;
        }

        if (! Hash::check($code, $user->two_factor_otp_code)) {
            return false;
        }

        $user->forceFill([
            'two_factor_verified_at' => now(),
            'two_factor_otp_code' => null,
            'two_factor_otp_expires_at' => null,
        ])->save();

        return true;
    }

    /**
     * Generate a 6-digit OTP, store it hashed on the user, and email it.
     * Silently succeeds even when the email is not found (prevents enumeration).
     */
    public function sendForgotPasswordOtp(string $email): void
    {
        /** @var User|null $user */
        $user = $this->userRepository->findByColumnName('email', $email);

        if (! $user) {
            return;
        }

        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'password_reset_otp' => Hash::make($code),
            'password_reset_otp_expires_at' => now()->addMinutes(10),
            'password_reset_token' => null,
            'password_reset_token_expires_at' => null,
        ])->save();

        Mail::to($user->email)->queue(new ForgotPasswordOtpMail($user, $code));
    }

    /**
     * Generate a short-lived reset token and email a reset link.
     * Silently succeeds even when the email is not found (prevents enumeration).
     */
    public function sendForgotPasswordResetLink(string $email): void
    {
        /** @var User|null $user */
        $user = $this->userRepository->findByColumnName('email', $email);

        if (! $user) {
            return;
        }

        $resetToken = bin2hex(random_bytes(32));
        $resetUrl = $this->buildPasswordResetUrl($user->email, $resetToken);

        $user->forceFill([
            'password_reset_otp' => null,
            'password_reset_otp_expires_at' => null,
            'password_reset_token' => Hash::make($resetToken),
            'password_reset_token_expires_at' => now()->addMinutes(15),
        ])->save();

        Mail::to($user->email)->queue(new ForgotPasswordResetLinkMail($user, $resetUrl));
    }

    /**
     * Verify the forgot-password OTP and, on success, return a short-lived reset token.
     * Returns null when the OTP is invalid or expired.
     */
    public function verifyForgotPasswordOtp(string $email, string $otp): ?string
    {
        /** @var User|null $user */
        $user = $this->userRepository->findByColumnName('email', $email);

        if (! $user) {
            return null;
        }

        if (! $user->password_reset_otp || ! $user->password_reset_otp_expires_at) {
            return null;
        }

        if (now()->gt($user->password_reset_otp_expires_at)) {
            return null;
        }

        if (! Hash::check($otp, $user->password_reset_otp)) {
            return null;
        }

        $resetToken = bin2hex(random_bytes(32));

        $user->forceFill([
            'password_reset_otp' => null,
            'password_reset_otp_expires_at' => null,
            'password_reset_token' => Hash::make($resetToken),
            'password_reset_token_expires_at' => now()->addMinutes(15),
        ])->save();

        return $resetToken;
    }

    /**
     * Reset the user's password using the reset token obtained after OTP verification.
     * Returns true on success, false when the token is invalid or expired.
     */
    public function resetPasswordWithToken(string $email, string $resetToken, string $newPassword): bool
    {
        /** @var User|null $user */
        $user = $this->userRepository->findByColumnName('email', $email);

        if (! $user) {
            return false;
        }

        if (! $user->password_reset_token || ! $user->password_reset_token_expires_at) {
            return false;
        }

        if (now()->gt($user->password_reset_token_expires_at)) {
            return false;
        }

        if (! Hash::check($resetToken, $user->password_reset_token)) {
            return false;
        }

        $user->forceFill([
            'password' => $newPassword,
            'password_reset_token' => null,
            'password_reset_token_expires_at' => null,
        ])->save();

        return true;
    }

    private function buildPasswordResetUrl(string $email, string $resetToken): string
    {
        $base = rtrim((string) config('app.frontend_url'), '/');
        $path = '/'.ltrim((string) config('app.frontend_reset_password_path', '/reset-password'), '/');

        return $base.$path.'?email='.urlencode($email).'&token='.urlencode($resetToken);
    }

    /**
     * Register a new user.
     *
     * @param array $data
     * @param string|null $fcmToken
     * @return array
     */
    public function register(array $data, ?string $fcmToken = null): array
    {
        $data['password'] = Hash::make($data['password']);
        $data['status'] = $data['status'] ?? UserStatusEnum::INACTIVE;

        // Map site_id (from registration "Select Site") to current_site_id
        $data = $this->mapSiteIdToCurrentSiteId($data);

        if (! empty($data['current_site_id'])) {
            $site = Site::query()->find((int) $data['current_site_id']);
            if ($site?->company) {
                $this->companyQuotaService->assertCanAddUserToCompany($site->company);
            }
        }

        /** @var User $user */
        $user = $this->userRepository->create($data);

        // site_memberships primary row: ensured by User::booted() when current_site_id is set

        // Assign default role if provided
        if (isset($data['role'])) {
            $user->assignRole($data['role']);
        }

        if ($user->hasRole(UserRoleEnum::TECHNICIAN)) {
            $this->notifySiteLeadersOfNewTechnician($user);
        }

        // Store FCM token if provided
        if ($fcmToken) {
            $user->fcm_tokens()->create(['token' => $fcmToken, 'last_used_at' => now()]);
        }

        if ($user->email) {
            $appName = config('app.name');
            $welcomeContent = '<p>We are glad you joined us, '.e($user->first_name).'. Thank you for registering with '.e($appName).'. Your account is currently under review. You will be notified once it has been activated.</p>';

            event(new NotificationEvent(
                receiver: $user,
                sender: auth()->user() ?? $user,
                title: 'Welcome to '.$appName,
                content: $welcomeContent,
                reference: $user,
                sendEmail: true
            ));
        }

        return [
            'user' => $user,
        ];
    }

    /**
     * Notify active admins, site managers, and supervisors assigned to the same site
     * when a new technician self-registers (pending approval).
     */
    private function notifySiteLeadersOfNewTechnician(User $newUser): void
    {
        $siteId = $newUser->current_site_id;
        if (! $siteId) {
            return;
        }

        $site = Site::query()->find((int) $siteId);
        if (! $site) {
            return;
        }

        $siteLabel = $site->getTranslation('name', app()->getLocale())
            ?: $site->getTranslation('name', 'en')
            ?: 'Site #'.$site->id;

        $leaderRoles = [
            UserRoleEnum::ADMIN,
            UserRoleEnum::SITE_MANAGER,
            UserRoleEnum::SUPERVISOR,
        ];

        $recipients = User::query()
            ->where('users.id', '!=', $newUser->id)
            ->where('users.status', UserStatusEnum::ACTIVE)
            ->whereHas('assignedSites', function ($q) use ($siteId) {
                $q->where('sites.id', $siteId);
            })
            ->whereHas('roles', function ($q) use ($leaderRoles) {
                $q->whereIn('name', $leaderRoles);
            })
            ->get();

        $techName = $newUser->full_name;
        $appName = config('app.name');

        foreach ($recipients as $receiver) {
            event(new NotificationEvent(
                receiver: $receiver,
                sender: $newUser,
                title: 'New technician pending approval',
                content: '<p><strong>'.e($techName).'</strong> has registered as a technician at <strong>'.e($siteLabel).'</strong> and is awaiting account activation on '.e($appName).'.</p>',
                reference: $newUser,
                sendEmail: true
            ));
        }
    }

    /**
     * Logout user (revoke current token).
     *
     * @param User $user
     * @return void
     */
    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();
        /** @var ?\Laravel\Sanctum\PersonalAccessToken $token */
        if ($token) {
            $token->delete();
        }
    }

    /**
     * Soft-delete the authenticated user and revoke all sessions.
     */
    public function deleteAccount(User $user): void
    {
        $user->tokens()->delete();
        DeviceToken::query()->where('user_id', $user->id)->delete();
        $user->delete();
    }
}
