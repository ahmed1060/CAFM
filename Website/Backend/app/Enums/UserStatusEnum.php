<?php

namespace App\Enums;

class UserStatusEnum
{
    // Numeric status codes
    public const ACTIVE = 1;
    public const INACTIVE = 2;
    public const SUSPENDED = 3;

    public static function all(): array
    {
        return [
            self::ACTIVE,
            self::INACTIVE,
            self::SUSPENDED,
        ];
    }

    public static function getConstants(): array
    {
        return self::all();
    }

    /**
     * @return array<int, string>
     */
    public static function labels(): array
    {
        return [
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::SUSPENDED => 'Suspended',
        ];
    }
}
