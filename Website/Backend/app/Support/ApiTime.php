<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * A moment in time in an API reply (docs/v2/API-STANDARDS.md, decision D22).
 *
 * The standard is ISO 8601 with the offset: 2026-12-23T11:39:53+02:00. The web (X-Client: web) and
 * every app build that sends its version (X-App-Version) get it. The older builds get what they
 * always got, because they show some of these texts as they arrive. When the lowest app version we
 * accept is one that sends it, the old forms and this check go away (step F).
 */
final class ApiTime
{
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

    /** A day that was sent in English words, from an address that every client keeps reading as a day. */
    public static function day(?CarbonInterface $day): ?string
    {
        return self::standard() ? $day?->toDateString() : $day?->format('F j, Y');
    }

    /** Does this caller read the standard replies? */
    public static function standard(): bool
    {
        return strtolower(trim((string) request()->header(MobileClient::HEADER))) === self::WEB_CLIENT
            || MobileClient::version(request()) !== null;
    }
}
