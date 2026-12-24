<?php

namespace App\Enums;

class WorkingHoursTypeEnum
{
    public const HOURS_24 = 1;
    public const SHIFT_BASED = 2;

    public static function all(): array
    {
        return [
            self::HOURS_24,
            self::SHIFT_BASED,
        ];
    }

    public static function getConstants(): array
    {
        return self::all();
    }

    /**
     * Labels for API / UI (value => label).
     *
     * @return array<int, string>
     */
    public static function labels(): array
    {
        return [
            self::HOURS_24 => '24 Hours',
            self::SHIFT_BASED => 'Shift Based',
        ];
    }
}
