<?php

namespace App\Support;

use App\Enums\FrequencyEnum;
use Carbon\Carbon;

/**
 * How long a PPM may take once it opens (docs/CONCEPT-CHANGES.md, CC-1).
 *
 * The plan holds the number of days ("Due within (days)", column assign_due_days). One day means
 * the due day itself, and an empty plan gets one day. The deadline is written as 12:01 AM of the
 * day after the last day, so a PPM is overdue from that day on, never on its own due day.
 */
final class PpmDueWindow
{
    public const DEFAULT_DAYS = 1;

    private const CYCLE_DAYS = [
        FrequencyEnum::DAILY => 1,
        FrequencyEnum::WEEKLY => 7,
        FrequencyEnum::MONTHLY => 30,
        FrequencyEnum::QUARTERLY => 90,
        FrequencyEnum::YEARLY => 365,
    ];

    /** The moment a PPM due on $dueDate becomes overdue. */
    public static function deadline(Carbon|string $dueDate, ?int $days): Carbon
    {
        return Carbon::parse($dueDate)->startOfDay()
            ->addDays(max(self::DEFAULT_DAYS, $days ?? self::DEFAULT_DAYS))
            ->addMinute();
    }

    /**
     * The most days a plan may allow: its own cycle, so a PPM is late before the next one opens.
     *
     * V7: a machine plan's cycle is its calendar limit (every N x the frequency). A plan by running
     * hours only has no calendar cycle, so it may allow up to a year (docs/v7/CONCEPT-CHANGES.md, IC-4).
     */
    public static function maxDays(int $frequency, ?int $hoursInterval = null, ?int $calendarEvery = null): int
    {
        $year = self::CYCLE_DAYS[FrequencyEnum::YEARLY];
        $cycle = self::CYCLE_DAYS[$frequency] ?? $year;

        if ($calendarEvery !== null) {
            return $calendarEvery * $cycle;
        }

        return $hoursInterval !== null ? $year : $cycle;
    }
}
