<?php

namespace App\Enums;

class ServiceTypeEnum
{
    public const MAINTENANCE = 1;
    public const CLEANING = 2;
    public const PEST_CONTROL = 3;
    public const LANDSCAPE = 4;
    public const SECURITY = 5;
    public const TRANSPORTATION = 6;

    public static function all(): array
    {
        return [
            self::MAINTENANCE,
            self::CLEANING,
            self::PEST_CONTROL,
            self::LANDSCAPE,
            self::SECURITY,
            self::TRANSPORTATION,
        ];
    }

    public static function getConstants(): array
    {
        return self::all();
    }

    /** Labels for API (id + name). */
    public static function labels(): array
    {
        return [
            self::MAINTENANCE => 'Maintenance',
            self::CLEANING => 'Cleaning',
            self::PEST_CONTROL => 'Pest Control',
            self::LANDSCAPE => 'Landscape',
            self::SECURITY => 'Security',
            self::TRANSPORTATION => 'Transportation',
        ];
    }

    /** List for dropdowns: [['id' => 1, 'name' => 'Maintenance'], ...] */
    public static function listForApi(): array
    {
        $labels = self::labels();
        $result = [];
        foreach (self::all() as $id) {
            $result[] = ['id' => $id, 'name' => $labels[$id] ?? (string) $id];
        }

        return $result;
    }
}
