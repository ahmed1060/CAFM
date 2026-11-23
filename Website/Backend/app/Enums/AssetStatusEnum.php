<?php

namespace App\Enums;

class AssetStatusEnum
{
    public const OPERATIONAL = 1;
    public const UNDER_MAINTENANCE = 2;
    public const OFFLINE = 3;
    public const CRITICAL = 4;

    public static function all(): array
    {
        return [
            self::OPERATIONAL,
            self::UNDER_MAINTENANCE,
            self::OFFLINE,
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
            self::OPERATIONAL => 'Operational',
            self::UNDER_MAINTENANCE => 'Under Maintenance',
            self::OFFLINE => 'Offline',
            self::CRITICAL => 'Critical',
        ];
    }
}

