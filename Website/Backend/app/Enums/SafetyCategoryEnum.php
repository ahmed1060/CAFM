<?php

namespace App\Enums;

class SafetyCategoryEnum
{
    public const PRE_WORK = 1;
    public const ACTIVE_WORK = 2;
    public const POST_WORK = 3;
    public const EQUIPMENT_TOOLS = 4;
    public const SAFETY_ISOLATION = 5;
    public const EMERGENCY = 6;

    public static function all(): array
    {
        return [
            self::PRE_WORK,
            self::ACTIVE_WORK,
            self::POST_WORK,
            self::EQUIPMENT_TOOLS,
            self::SAFETY_ISOLATION,
            self::EMERGENCY,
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
            self::PRE_WORK => 'Pre Work',
            self::ACTIVE_WORK => 'Active Work',
            self::POST_WORK => 'Post Work',
            self::EQUIPMENT_TOOLS => 'Equipment & Tools',
            self::SAFETY_ISOLATION => 'Safety Isolation',
            self::EMERGENCY => 'Emergency',
        ];
    }
}
