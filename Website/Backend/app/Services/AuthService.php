<?php

namespace App\Services;

use App\Enums\SiteStatusEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Http\Middleware\ValidateLicenseKey;
use App\Mail\ForgotPasswordOtpMail;
use App\Mail\ForgotPasswordResetLinkMail;
use App\Models\Site;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Support\Audit\AuditSource;
use App\Support\Audit\AuditTrail;
use App\Support\PlatformAccess;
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
    public function __construct(
        private UserRepository $userRepository,
        private TwoFactorAuthentication $twoFactor,
        private AuthAttemptLimiter $attempts,
        private PasswordSetupLink $passwordSetupLink,
        private AuditTrail $audit,
    ) {
        parent::__construct($userRepository);
    }

    /**
     * Signs a person in and leaves a line in the audit log, whether it worked or not.
     */
    public function login(string $email, string $password, bool $remember = false, string $client = ''): array
    {
        $result = $this->attemptLogin($email, $password, $remember, $client);

        if ($result['token'] === null) {
            $this->audit->write(SystemLogAction::SIGN_IN_FAILED, $result['user'], metadata: ['reason' => $result['login_reason'], 'client' => $client ?: null], actorId: $result['user']->id);
        } elseif (! $result['two_factor_required']) {
            $this->audit->write(SystemLogAction::SIGNED_IN, $result['user'], metadata: ['client' => $client ?: null], actorId: $result['user']->id);
        }

        return $result;
    }

    /**
     * Authenticate user and generate token.
     *
     * @param string $email
     * @param string $password
     * @return array
     * @throws ValidationException
     */
    private function attemptLogin(string $email, string $password, bool $remember = false, string $client = ''): array
    {
        $this->attempts->ensureLoginAllowed($email);

        /** @var User|null $user */
        $user = $this->userRepository->findByColumnName('email', $email);
        $user = $user?->is_system ? null : $user; // P1-26: the System account can never sign in or reset

        if (! $user || ! Hash::check($password, $user->password)) {
            $locked = $this->attempts->loginFailed($email);
            // No account: only the email that was typed. An account: the line is on its page.
            $typed = ['email' => $email, 'client' => $client ?: null];
            $this->audit->write(SystemLogAction::SIGN_IN_FAILED, $user, metadata: ['reason' => 'wrong_password', ...$typed]);
            if ($locked) {
                $this->audit->write(SystemLogAction::SIGN_IN_LOCKED, $user, metadata: $typed);
            }

            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $this->attempts->loginSucceeded($email);

        // If user is not active, return user with null token (no exception)
        if ($user->status !== UserStatusEnum::ACTIVE) {

            return [
                'user' => $user,
                'token' => null,
                'login_reason' => 'account_inactive',
            ];
        }

        // Owner decisions (Dec 22 and 28): the role and the user's own boxes say where they may work.
        $refusal = PlatformAccess::refusal($user, $client);
        if ($refusal !== null) {
            return [
                'user' => $user,
                'token' => null,
                'login_reason' => 'platform_not_allowed',
                'refusal' => $refusal,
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

        if ($this->twoFactor->isRequiredFor($user)) {
            return [
                'user' => $user,
                'token' => $this->twoFactor->begin($user, $remember),
                'two_factor_required' => true,
            ];
        }

        $user->forceFill([
            'two_factor_verified_at' => now(),
            'two_factor_otp_code' => null,
            'two_factor_otp_expires_at' => null,
        ])->save();

        return [
            'user' => $user,
            'token' => $user->createToken('auth-token', [ValidateLicenseKey::LICENSED_ABILITY], ApiTokenLifetime::expiresAt($remember))->plainTextToken,
            'two_factor_required' => false,
        ];
    }

    public function recordLoginDevice(User $user, string $fcmToken): void
    {
        $user->forceFill(['fcm_token' => $fcmToken, 'fcm_token_last_used_at' => now()])->save();
    }

    /**
     * Generate a 6-digit OTP, store it hashed on the user, and email it.
     * Silently succeeds even when the email is not found (prevents enumeration).
     */
    public function sendForgotPasswordOtp(string $email): void
    {
        $this->attempts->sendResetEmail($email);

        /** @var User|null $user */
        $user = $this->userRepository->findByColumnName('email', $email);
        $user = $user?->is_system ? null : $user; // P1-26: the System account can never sign in or reset

        if (! $user) {
            return;
        }

        $this->audit->write(SystemLogAction::PASSWORD_RESET_REQUESTED, $user);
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
        $this->attempts->sendResetEmail($email);

        /** @var User|null $user */
        $user = $this->userRepository->findByColumnName('email', $email);
        $user = $user?->is_system ? null : $user; // P1-26: the System account can never sign in or reset

        if (! $user) {
            return;
        }

        $this->audit->write(SystemLogAction::PASSWORD_RESET_REQUESTED, $user);
        $resetUrl = $this->passwordSetupLink->issue($user, 15);

        Mail::to($user->email)->queue(new ForgotPasswordResetLinkMail($user, $resetUrl));
    }

    /**
     * Verify the forgot-password OTP and, on success, return a short-lived reset token.
     * Returns null when the OTP is invalid or expired.
     */
    public function verifyForgotPasswordOtp(string $email, string $otp): ?string
    {
        $this->attempts->ensureResetCodeAllowed($email);

        /** @var User|null $user */
        $user = $this->userRepository->findByColumnName('email', $email);
        $user = $user?->is_system ? null : $user; // P1-26: the System account can never sign in or reset

        if (! $user
            || ! $user->password_reset_otp
            || ! $user->password_reset_otp_expires_at
            || now()->gt($user->password_reset_otp_expires_at)
            || ! Hash::check($otp, $user->password_reset_otp)) {
            $this->attempts->resetCodeFailed($email);

            return null;
        }

        $this->attempts->resetCodeSucceeded($email);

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
        $user = $user?->is_system ? null : $user; // P1-26: the System account can never sign in or reset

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

        // They proved who they are with the link, so the change is theirs.
        AuditSource::as((int) $user->id, fn () => $user->forceFill([
            'password' => $newPassword,
            'password_reset_token' => null,
            'password_reset_token_expires_at' => null,
        ])->save());

        return true;
    }

    /**
     * Logout user (revoke current token).
     *
     * @param User $user
     * @return void
     */
    public function logout(User $user, ?string $deviceToken = null): void
    {
        $token = $user->currentAccessToken();
        /** @var ?\Laravel\Sanctum\PersonalAccessToken $token */
        if ($token) {
            $token->delete();
        }
        $this->audit->write(SystemLogAction::SIGNED_OUT, $user, actorId: $user->id);

        // API-18: the signed-out device stops receiving this user's pushes.
        if ($deviceToken !== null && $deviceToken !== '') {
            app(DeviceTokenService::class)->removeToken($user, $deviceToken);
        }
    }
}
