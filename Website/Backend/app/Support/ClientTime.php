<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * A date and time sent by the web or the app. They send it with its zone (often UTC, "...Z"),
 * and Eloquent saves the clock reading as it is, so it is turned into the server's own zone
 * first. A time sent with no zone is read as the server's.
 */
final class ClientTime
{
    public static function parse(?string $value): ?Carbon
    {
        return $value === null || trim($value) === ''
            ? null
            : Carbon::parse($value)->setTimezone(config('app.timezone'));
    }
}
