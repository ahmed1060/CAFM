<?php

namespace App\Support;

use App\Enums\FrequencyEnum;
use Carbon\Carbon;

/**
 * P1-28 (DB-08): PPM due dates are counted from an anchor date, never chained from the
 * last due date, and months never overflow. A plan that starts on 31 Jan is due on
 * 28/29 Feb, 31 Mar, 30 Apr, 31 May ... instead of drifting to 3 Mar, 3 Apr, ...
 */
final class PpmSchedule
{
    private const MAX_STEPS = 10000;

    /** The anchor moved forward by $steps periods of the frequency. */
    public static function step(Carbon $anchor, int $frequency, int $steps): Carbon
    {
        $date = $anchor->copy()->startOfDay();

        return match ($frequency) {
            FrequencyEnum::DAILY => $date->addDays($steps),
            FrequencyEnum::WEEKLY => $date->addWeeks($steps),
            FrequencyEnum::QUARTERLY => $date->addMonthsNoOverflow(3 * $steps),
            FrequencyEnum::YEARLY => $date->addYearsNoOverflow($steps),
            default => $date->addMonthsNoOverflow($steps), // MONTHLY and unknown values
        };
    }

    /** First scheduled date on or after $date. */
    public static function firstOnOrAfter(Carbon $anchor, int $frequency, Carbon $date): Carbon
    {
        return self::first($anchor, $frequency, fn (Carbon $c) => $c->gte($date->copy()->startOfDay()));
    }

    /** First scheduled date strictly after $date. */
    public static function firstAfter(Carbon $anchor, int $frequency, Carbon $date): Carbon
    {
        return self::first($anchor, $frequency, fn (Carbon $c) => $c->gt($date->copy()->startOfDay()));
    }

    /** Whether $date is one of the anchor's scheduled dates. */
    public static function isOnSchedule(Carbon $anchor, int $frequency, Carbon $date): bool
    {
        return self::firstOnOrAfter($anchor, $frequency, $date)->isSameDay($date);
    }

    private static function first(Carbon $anchor, int $frequency, callable $accept): Carbon
    {
        for ($n = 0; $n < self::MAX_STEPS; $n++) {
            $candidate = self::step($anchor, $frequency, $n);
            if ($accept($candidate)) {
                return $candidate;
            }
        }

        return self::step($anchor, $frequency, self::MAX_STEPS);
    }
}
