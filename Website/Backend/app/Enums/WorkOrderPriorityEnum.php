<?php

namespace App\Enums;

class WorkOrderPriorityEnum
{
    public const EMERGENCY = 1;
    public const HIGH = 2;
    public const MEDIUM = 3;
    public const LOW = 4;

    public static function all(): array
    {
        return [
            self::EMERGENCY,
            self::HIGH,
            self::MEDIUM,
            self::LOW,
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
            self::EMERGENCY => 'Emergency',
            self::HIGH => 'High',
            self::MEDIUM => 'Medium',
            self::LOW => 'Low',
        ];
    }
}
