<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * How long an API sign-in lasts (P1-14, SEC-07).
 *
 * A normal sign-in lasts `sanctum.default_expiration` minutes (7 days).
 * With "remember me" it lasts `sanctum.expiration` minutes (30 days), which is
 * also the hard limit Sanctum checks for every token.
 */
class ApiTokenLifetime
{
    public static function minutes(bool $remember): int
    {
        return $remember ? (int) config('sanctum.expiration') : self::defaultMinutes();
    }

    public static function expiresAt(bool $remember): ?CarbonInterface
    {
        $minutes = self::minutes($remember);

        return $minutes > 0 ? now()->addMinutes($minutes) : null;
    }

    /**
     * Tokens made before "remember me" have no expires_at: they get the normal length.
     */
    public static function withinLifetime(PersonalAccessToken $token): bool
    {
        if ($token->expires_at !== null) {
            return $token->expires_at->isFuture();
        }

        $minutes = self::defaultMinutes();

        return $minutes <= 0 || $token->created_at === null || $token->created_at->gt(now()->subMinutes($minutes));
    }

    private static function defaultMinutes(): int
    {
        $cap = (int) config('sanctum.expiration');
        $default = (int) config('sanctum.default_expiration', $cap);

        return $cap > 0 && ($default <= 0 || $default > $cap) ? $cap : $default;
    }
}
