<?php

namespace App\Enums;

class UnitStatusEnum
{
    public const ACTIVE = 1;

    public const INACTIVE = 2;

    /**
     * @return array<int, int>
     */
    public static function all(): array
    {
        return [
            self::ACTIVE,
            self::INACTIVE,
        ];
    }
}
