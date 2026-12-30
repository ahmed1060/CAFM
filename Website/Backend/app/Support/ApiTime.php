<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * A moment in time in an API reply (docs/v2/API-STANDARDS.md, decision D22).
 *
 * The standard is ISO 8601 with the offset: 2026-12-23T11:39:53+02:00. The web says who it is
 * (X-Client: web) and gets it. Everyone else gets what they always got, because the app builds
 * in the field show some of these texts as they arrive. When the lowest app version we accept
 * reads the standard, the old forms and the header check go away.
 */
final class ApiTime
{
    public const HEADER = 'X-Client';

    public const WEB_CLIENT = 'web';

    public static function of(?CarbonInterface $time): ?string
    {
        return self::standard() ? $time?->toIso8601String() : $time?->toDateTimeString();
    }

    /** A moment that was sent as words ("2 days ago", in English). The screen writes the words now. */
    public static function ago(?CarbonInterface $time): ?string
    {
        return self::standard() ? $time?->toIso8601String() : $time?->diffForHumans();
    }

    /** A moment that was sent in UTC with microseconds. */
    public static function utc(?CarbonInterface $time): ?string
    {
        return self::standard() ? $time?->toIso8601String() : $time?->toISOString();
    }

    /** A day that was sent in English words ("December 23, 2026"). */
    public static function written(?CarbonInterface $time): ?string
    {
        return self::standard() ? $time?->toIso8601String() : $time?->format('F j, Y');
    }

    private static function standard(): bool
    {
        return strtolower(trim((string) request()->header(self::HEADER))) === self::WEB_CLIENT;
    }
}
