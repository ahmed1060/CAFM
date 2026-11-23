<?php

namespace App\Enums;

class MaintenanceCategoryEnum
{
    public const CIVIL = 1;
    public const ELECTRICAL = 2;
    public const MECHANICAL = 3;
    public const PLUMBING = 4;
    public const FIRE_FIGHTING = 5;
    public const FIRE_ALARM = 6;
    public const HVAC = 7;

    public static function all(): array
    {
        return [
            self::CIVIL,
            self::ELECTRICAL,
            self::MECHANICAL,
            self::PLUMBING,
            self::FIRE_FIGHTING,
            self::FIRE_ALARM,
            self::HVAC,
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
            self::CIVIL => 'Civil',
            self::ELECTRICAL => 'Electrical',
            self::MECHANICAL => 'Mechanical',
            self::PLUMBING => 'Plumbing',
            self::FIRE_FIGHTING => 'Fire Fighting',
            self::FIRE_ALARM => 'Fire Alarm',
            self::HVAC => 'HVAC',
        ];
    }

    /** List for dropdowns: [['id' => 1, 'name' => 'Civil'], ...] */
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
