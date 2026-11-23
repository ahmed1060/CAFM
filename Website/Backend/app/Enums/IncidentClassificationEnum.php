<?php

namespace App\Enums;

class IncidentClassificationEnum
{
    public const PERSONNEL = 1;
    public const EQUIPMENT_ASSET = 2;
    public const ENVIRONMENT = 3;
    public const PROCESS_DEVIATION = 4;
    public const PROPERTY_DAMAGE = 5;
    public const SECURITY = 6;
    public const NEAR_MISS = 7;

    public static function all(): array
    {
        return [
            self::PERSONNEL,
            self::EQUIPMENT_ASSET,
            self::ENVIRONMENT,
            self::PROCESS_DEVIATION,
            self::PROPERTY_DAMAGE,
            self::SECURITY,
            self::NEAR_MISS,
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
            self::PERSONNEL => 'Personnel',
            self::EQUIPMENT_ASSET => 'Equipment/Asset',
            self::ENVIRONMENT => 'Environment',
            self::PROCESS_DEVIATION => 'Process Deviation',
            self::PROPERTY_DAMAGE => 'Property Damage',
            self::SECURITY => 'Security',
            self::NEAR_MISS => 'Near Miss',
        ];
    }
}
