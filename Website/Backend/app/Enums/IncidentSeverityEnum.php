<?php

namespace App\Enums;

class IncidentSeverityEnum
{
    public const MINOR = 1;
    public const MODERATE = 2;
    public const SERIOUS = 3;
    public const CRITICAL = 4;

    public static function all(): array
    {
        return [
            self::MINOR,
            self::MODERATE,
            self::SERIOUS,
            self::CRITICAL,
        ];
    }

    public static function getConstants(): array
    {
        return self::all();
    }

    /**
     * Labels for dropdown/display (value => label).
     *
     * @return array<int, string>
     */
    public static function labels(): array
    {
        return [
            self::MINOR => 'Minor',
            self::MODERATE => 'Moderate',
            self::SERIOUS => 'Serious',
            self::CRITICAL => 'Critical',
        ];
    }
}
