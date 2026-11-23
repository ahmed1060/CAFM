<?php

namespace App\Enums;

class PpmPlanStatusEnum
{
    public const ACTIVE = 1;
    public const PAUSED = 2;
    public const COMPLETED = 3;
    public const DRAFT = 4;

    public static function all(): array
    {
        return [
            self::ACTIVE,
            self::PAUSED,
            self::COMPLETED,
            self::DRAFT,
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
            self::ACTIVE => 'Active',
            self::PAUSED => 'Paused',
            self::COMPLETED => 'Completed',
            self::DRAFT => 'Draft',
        ];
    }
}

