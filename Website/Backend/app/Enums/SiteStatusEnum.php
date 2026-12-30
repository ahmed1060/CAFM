<?php

namespace App\Enums;

class SiteStatusEnum
{
    public const ACTIVE = 1;
    public const INACTIVE = 2;
    public const UNDER_MAINTENANCE = 3;
    public const PENDING_ONBOARDING = 4;

    public static function all(): array
    {
        return [
            self::ACTIVE,
            self::INACTIVE,
            self::UNDER_MAINTENANCE,
            self::PENDING_ONBOARDING,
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
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::UNDER_MAINTENANCE => 'Under Maintenance',
            self::PENDING_ONBOARDING => 'Pending Onboarding',
        ];
    }
}
