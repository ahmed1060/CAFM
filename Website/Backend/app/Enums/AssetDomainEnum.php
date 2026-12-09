<?php

namespace App\Enums;

/**
 * Kind of asset: building services (facility) or a production machine and its parts (industrial).
 * Shown on screen as "Asset Domain" so it is not mixed up with the category's "Type" level.
 */
class AssetDomainEnum
{
    public const FACILITY = 1;
    public const INDUSTRIAL = 2;

    public static function all(): array
    {
        return [self::FACILITY, self::INDUSTRIAL];
    }

    public static function labels(): array
    {
        return [
            self::FACILITY => 'Facility',
            self::INDUSTRIAL => 'Industrial',
        ];
    }

    public static function labelsAr(): array
    {
        return [
            self::FACILITY => 'مرافق',
            self::INDUSTRIAL => 'صناعي',
        ];
    }
}
