<?php

namespace App\Services;

use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Http\Middleware\ValidateLicenseKey;
use App\Mail\TwoFactorOtpMail;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Support\Audit\AuditTrail;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;

class TwoFactorAuthentication
{
    public const PENDING_ABILITY = '2fa:pending';

    public const VERIFIED_ABILITY = '2fa:verified';

    private const PENDING_TOKEN = 'two-factor-challenge';

    /** The sign-in token after the code is checked keeps "remember me" (P1-14). */
    private const REMEMBER_PENDING_TOKEN = 'two-factor-challenge-remember';

    private const CODE_LIFETIME_MINUTES = 10;

    public function __construct(private AuditTrail $audit)
    {
    }

    public function isRequiredFor(User $user): bool
    {
        if ($user->hasAnyRole([UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER, UserRoleEnum::SUPER_ADMIN])) {
            return false;
        }

        // P1-17: a company admin works across the company, so the rule comes from their
        // company and every company of their sites, with or without a current site.
        if ($user->isCompanyAdmin()) {
            $companyIds = array_filter([
                $user->company_id,
                ...$user->getCompanyIdsFromAssignedSites(),
            ]);

            return $companyIds !== []
                && Company::query()->whereKey(array_unique($companyIds))->where('two_factor_required', true)->exists();
        }

        if (! $user->current_site_id) {
            return false;
        }

        $site = Site::query()->with('company')->find($user->current_site_id);

        return (bool) $site?->company?->two_factor_required;
    }

    public function begin(User $user, bool $remember = false): string
    {
        return DB::transaction(function () use ($user, $remember) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $locked->tokens()->whereIn('name', [self::PENDING_TOKEN, self::REMEMBER_PENDING_TOKEN])->delete();
            $locked->forceFill(['two_factor_verified_at' => null])->save();
            if (! $locked->two_factor_otp_code || ! $locked->two_factor_otp_expires_at?->isFuture()) {
                $this->issueCode($locked);
            }

            $name = $remember ? self::REMEMBER_PENDING_TOKEN : self::PENDING_TOKEN;

            return $locked->createToken($name, [self::PENDING_ABILITY], now()->addMinutes(15))->plainTextToken;
        });
    }

    public function resend(User $user): void
    {
        DB::transaction(function () use ($user) {
            $locked = $this->lockPendingUser($user);
            $nextSend = $locked->two_factor_otp_expires_at?->copy()->subMinutes(self::CODE_LIFETIME_MINUTES - 1);
            if ($nextSend?->isFuture()) {
                throw new ThrottleRequestsException('Wait before requesting another code.', null, ['Retry-After' => (string) ceil(now()->diffInSeconds($nextSend, true))]);
            }

            $this->issueCode($locked);
        });
    }

    public function exchange(User $user, string $code): ?string
    {
        return DB::transaction(function () use ($user, $code) {
            $locked = $this->lockPendingUser($user);
            $attempts = self::attemptsKey($locked);
            if (RateLimiter::tooManyAttempts($attempts, 5)) {
                throw new ThrottleRequestsException('Too many verification attempts.', null, ['Retry-After' => (string) RateLimiter::availableIn($attempts)]);
            }

            if (! $locked->two_factor_otp_code || ! $locked->two_factor_otp_expires_at?->isFuture() || ! Hash::check($code, $locked->two_factor_otp_code)) {
                $stopped = RateLimiter::hit($attempts, 900) === 5;
                $this->audit->write(SystemLogAction::SIGN_IN_FAILED, $user, metadata: ['reason' => 'wrong_code']);
                if ($stopped) {
                    $this->audit->write(SystemLogAction::SIGN_IN_LOCKED, $user, metadata: ['reason' => 'wrong_code']);
                }

                return null;
            }

            $locked->forceFill([
                'two_factor_verified_at' => now(),
                'two_factor_otp_code' => null,
                'two_factor_otp_expires_at' => null,
            ])->save();
            $remember = $user->currentAccessToken()->name === self::REMEMBER_PENDING_TOKEN;
            $locked->tokens()->whereKey($user->currentAccessToken()->getKey())->delete();
            $token = $locked->createToken('auth-token', [ValidateLicenseKey::LICENSED_ABILITY, self::VERIFIED_ABILITY], ApiTokenLifetime::expiresAt($remember))->plainTextToken;
            DB::afterCommit(fn () => RateLimiter::clear($attempts));
            $this->audit->write(SystemLogAction::SIGNED_IN, $locked, metadata: ['two_factor' => true]);

            return $token;
        });
    }

    /** The counter of wrong sign-in codes. */
    public static function attemptsKey(User $user): string
    {
        return 'two-factor:verify:'.$user->id;
    }

    private function lockPendingUser(User $user): User
    {
        $token = $user->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken && $token->abilities === [self::PENDING_ABILITY], 403);

        $locked = User::query()->lockForUpdate()->findOrFail($user->id);
        $pending = $locked->tokens()->whereKey($token->getKey())->where('expires_at', '>', now())->lockForUpdate()->first();
        abort_unless($locked->status === UserStatusEnum::ACTIVE && $pending, 401);

        return $locked;
    }

    private function issueCode(User $user): void
    {
        $code = (string) random_int(100000, 999999);
        $user->forceFill([
            'two_factor_otp_code' => Hash::make($code),
            'two_factor_otp_expires_at' => now()->addMinutes(self::CODE_LIFETIME_MINUTES),
        ])->save();

        Mail::to($user->email)->queue((new TwoFactorOtpMail($user, $code))->afterCommit());
    }
}
