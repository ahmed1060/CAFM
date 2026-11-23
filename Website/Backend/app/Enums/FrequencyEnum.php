<?php

namespace App\Enums;

class FrequencyEnum
{
    public const DAILY = 1;
    public const WEEKLY = 2;
    public const MONTHLY = 3;
    public const QUARTERLY = 4;
    public const YEARLY = 5;

    public static function all(): array
    {
        return [
            self::DAILY,
            self::WEEKLY,
            self::MONTHLY,
            self::QUARTERLY,
            self::YEARLY,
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
            self::DAILY => 'Daily',
            self::WEEKLY => 'Weekly',
            self::MONTHLY => 'Monthly',
            self::QUARTERLY => 'Quarterly',
            self::YEARLY => 'Yearly',
        ];
    }
}

