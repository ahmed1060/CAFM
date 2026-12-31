<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * SEC-14: per-account limits on sign-in and password reset.
 *
 * Keys come from the email that was typed, whether or not an account has it, so a
 * 429 never tells anyone that an email is registered.
 */
class AuthAttemptLimiter
{
    /** Wrong passwords for one account from one IP address, per window. */
    public const LOGIN_FAILURES_PER_IP = 5;

    /** Wrong passwords for one account from all IP addresses, per window. */
    public const LOGIN_FAILURES_PER_ACCOUNT = 20;

    /** Reset emails one address can be sent, per window. */
    public const RESET_EMAILS = 3;

    /** Wrong reset codes for one account, per window. */
    public const RESET_CODE_FAILURES = 5;

    public const WINDOW_SECONDS = 900;

    public function ensureLoginAllowed(string $email): void
    {
        $this->ensureAllowed($this->loginKeys($email), 'Too many sign-in attempts. Try again later.');
    }

    /** @return bool whether this wrong password is the one that stopped the account */
    public function loginFailed(string $email): bool
    {
        $locked = false;
        foreach ($this->loginKeys($email) as $key => $maxAttempts) {
            $locked = RateLimiter::hit($key, self::WINDOW_SECONDS) === $maxAttempts || $locked;
        }

        return $locked;
    }

    public function loginSucceeded(string $email): void
    {
        foreach (array_keys($this->loginKeys($email)) as $key) {
            RateLimiter::clear($key);
        }
    }

    /**
     * CC-37: forgets every wrong try of this person, so they can sign in at once: passwords from
     * any address, the sign-in code, reset emails and reset codes.
     *
     * Which addresses the wrong passwords came from isn't kept, so those counters can't be found
     * and cleared. A new marker moves the account to fresh ones; the old ones run out by themselves
     * within the window, and so does the marker after them.
     */
    public function unlock(User $user): void
    {
        $account = $this->account($user->email);

        RateLimiter::clear('login:account:'.$account);
        Cache::put($this->unlockedKey($account), Str::random(), self::WINDOW_SECONDS + 60);
        RateLimiter::clear(TwoFactorAuthentication::attemptsKey($user));
        RateLimiter::clear($this->resetEmailKey($user->email));
        RateLimiter::clear($this->resetCodeKey($user->email));
    }

    /** Counts the email as sent, or refuses it once the address has had its share. */
    public function sendResetEmail(string $email): void
    {
        $key = $this->resetEmailKey($email);
        $this->ensureAllowed([$key => self::RESET_EMAILS], 'Too many reset requests. Try again later.');
        RateLimiter::hit($key, self::WINDOW_SECONDS);
    }

    public function ensureResetCodeAllowed(string $email): void
    {
        $this->ensureAllowed([$this->resetCodeKey($email) => self::RESET_CODE_FAILURES], 'Too many attempts. Try again later.');
    }

    public function resetCodeFailed(string $email): void
    {
        RateLimiter::hit($this->resetCodeKey($email), self::WINDOW_SECONDS);
    }

    public function resetCodeSucceeded(string $email): void
    {
        RateLimiter::clear($this->resetCodeKey($email));
    }

    /**
     * @return array<string, int>
     */
    private function loginKeys(string $email): array
    {
        $account = $this->account($email);

        return [
            'login:account:'.$account => self::LOGIN_FAILURES_PER_ACCOUNT,
            'login:account-ip:'.sha1($account.'|'.request()->ip().Cache::get($this->unlockedKey($account), '')) => self::LOGIN_FAILURES_PER_IP,
        ];
    }

    private function unlockedKey(string $account): string
    {
        return 'login:unlocked:'.$account;
    }

    private function resetEmailKey(string $email): string
    {
        return 'password-reset:send:'.$this->account($email);
    }

    private function resetCodeKey(string $email): string
    {
        return 'password-reset:code:'.$this->account($email);
    }

    private function account(string $email): string
    {
        return sha1(Str::lower(trim($email)));
    }

    /**
     * @param  array<string, int>  $limits
     */
    private function ensureAllowed(array $limits, string $message): void
    {
        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw new ThrottleRequestsException($message, null, ['Retry-After' => (string) RateLimiter::availableIn($key)]);
            }
        }
    }
}
