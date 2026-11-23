<?php

namespace App\Enums;

/**
 * Allowed incident type labels (stored in incidents.type as strings).
 */
class IncidentTypeEnum
{
    public const SLIP = 'Slip';
    public const LEAK = 'Leak';
    public const FIRE = 'Fire';
    public const THEFT = 'Theft';
    public const INJURY = 'Injury';
    public const ACCIDENT = 'Accident';
    public const NEAR_MISS = 'Near Miss';
    public const HAZARD = 'Hazard';
    public const ALARM = 'Alarm';
    public const SAFETY_INCIDENT = 'Safety Incident';
    public const ENVIRONMENTAL = 'Environmental';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::SLIP,
            self::LEAK,
            self::FIRE,
            self::THEFT,
            self::INJURY,
            self::ACCIDENT,
            self::NEAR_MISS,
            self::HAZARD,
            self::ALARM,
            self::SAFETY_INCIDENT,
            self::ENVIRONMENTAL,
        ];
    }

    /**
     * Labels for dropdown/display (same as stored values).
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::all() as $type) {
            $labels[$type] = $type;
        }

        return $labels;
    }
}
