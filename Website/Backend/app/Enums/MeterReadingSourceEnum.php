<?php

namespace App\Enums;

/**
 * V7 S4: where a running-hours reading came from (asset_meter_readings.source).
 */
class MeterReadingSourceEnum
{
    /** Typed in by a person (one machine, or a line round). */
    public const ENTERED = 1;

    /** Given when a PPM was finished. */
    public const PPM_FINISH = 2;

    /** Loaded from a file. */
    public const IMPORTED = 3;

    /** The counter was replaced: this is the new counter's first reading. */
    public const METER_REPLACED = 4;

    /** @return list<int> */
    public static function all(): array
    {
        return [self::ENTERED, self::PPM_FINISH, self::IMPORTED, self::METER_REPLACED];
    }

    /** @return array<int, string> */
    public static function labels(): array
    {
        return [
            self::ENTERED => 'Entered',
            self::PPM_FINISH => 'PPM finished',
            self::IMPORTED => 'Imported',
            self::METER_REPLACED => 'Meter replaced',
        ];
    }
}
