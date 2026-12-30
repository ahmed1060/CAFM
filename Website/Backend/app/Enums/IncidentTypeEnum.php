<?php

namespace App\Enums;

/**
 * The one list of incident types (stored in incidents.type as strings).
 *
 * CLS-05 (IC-12): each type carries its classification, so the two can't disagree and nobody
 * picks both. Only "Other" says nothing by itself; its classification is chosen by the reporter.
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
    public const EQUIPMENT_FAILURE = 'Equipment Failure';
    public const PROCESS_DEVIATION = 'Process Deviation';
    public const PROPERTY_DAMAGE = 'Property Damage';
    public const SECURITY = 'Security';
    public const OTHER = 'Other';

    /** The type a classification stands for when an older app sends the classification instead. */
    private const TYPE_OF_CLASSIFICATION = [
        IncidentClassificationEnum::PERSONNEL => self::SAFETY_INCIDENT,
        IncidentClassificationEnum::EQUIPMENT_ASSET => self::EQUIPMENT_FAILURE,
        IncidentClassificationEnum::ENVIRONMENT => self::ENVIRONMENTAL,
        IncidentClassificationEnum::PROCESS_DEVIATION => self::PROCESS_DEVIATION,
        IncidentClassificationEnum::PROPERTY_DAMAGE => self::PROPERTY_DAMAGE,
        IncidentClassificationEnum::SECURITY => self::SECURITY,
        IncidentClassificationEnum::NEAR_MISS => self::NEAR_MISS,
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_keys(self::classificationMap());
    }

    /**
     * Every type with the classification it carries; null means the reporter chooses it.
     *
     * @return array<string, int|null>
     */
    public static function classificationMap(): array
    {
        return [
            self::SLIP => IncidentClassificationEnum::PERSONNEL,
            self::LEAK => IncidentClassificationEnum::EQUIPMENT_ASSET,
            self::FIRE => IncidentClassificationEnum::PROPERTY_DAMAGE,
            self::THEFT => IncidentClassificationEnum::SECURITY,
            self::INJURY => IncidentClassificationEnum::PERSONNEL,
            self::ACCIDENT => IncidentClassificationEnum::PERSONNEL,
            self::NEAR_MISS => IncidentClassificationEnum::NEAR_MISS,
            self::HAZARD => IncidentClassificationEnum::PERSONNEL,
            self::ALARM => IncidentClassificationEnum::PROCESS_DEVIATION,
            self::SAFETY_INCIDENT => IncidentClassificationEnum::PERSONNEL,
            self::ENVIRONMENTAL => IncidentClassificationEnum::ENVIRONMENT,
            self::EQUIPMENT_FAILURE => IncidentClassificationEnum::EQUIPMENT_ASSET,
            self::PROCESS_DEVIATION => IncidentClassificationEnum::PROCESS_DEVIATION,
            self::PROPERTY_DAMAGE => IncidentClassificationEnum::PROPERTY_DAMAGE,
            self::SECURITY => IncidentClassificationEnum::SECURITY,
            self::OTHER => null,
        ];
    }

    /**
     * The classification a type carries. Null for "Other" and for free text saved before IC-12.
     */
    public static function classificationOf(mixed $type): ?int
    {
        return is_string($type) ? (self::classificationMap()[$type] ?? null) : null;
    }

    /**
     * The type behind what a phone sent. App builds before IC-12 send a classification's label or
     * number as "incident_type", and older ones other wording; all of them must keep working.
     */
    public static function fromReported(string $wording): string
    {
        $wording = mb_strtolower(trim($wording));

        foreach (self::all() as $type) {
            if (mb_strtolower($type) === $wording) {
                return $type;
            }
        }

        if (ctype_digit($wording) && isset(self::TYPE_OF_CLASSIFICATION[(int) $wording])) {
            return self::TYPE_OF_CLASSIFICATION[(int) $wording];
        }

        $keywords = [
            'near miss' => self::NEAR_MISS,
            'environment' => self::ENVIRONMENTAL,
            'property' => self::PROPERTY_DAMAGE,
            'equipment' => self::EQUIPMENT_FAILURE,
            'deviation' => self::PROCESS_DEVIATION,
            'security' => self::SECURITY,
            'personnel' => self::SAFETY_INCIDENT,
        ];
        foreach ($keywords as $keyword => $type) {
            if (str_contains($wording, $keyword)) {
                return $type;
            }
        }

        return self::OTHER;
    }

    /**
     * Labels for dropdown/display (same as stored values).
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return array_combine(self::all(), self::all());
    }
}
