<?php

namespace App\Enums;

class ContributingFactorEnum
{
    public const INADEQUATE_TRAINING = 'Inadequate Training';
    public const UNSAFE_CONDITIONS = 'Unsafe Conditions';
    public const LACK_OF_PPE = 'Lack of PPE';
    public const COMMUNICATION_FAILURE = 'Communication Failure';
    public const EQUIPMENT_FAILURE = 'Equipment Failure';
    public const PROCEDURAL_VIOLATION = 'Procedural Violation';
    public const POOR_VISIBILITY = 'Poor Visibility';
    public const TIME_PRESSURE = 'Time Pressure';

    /**
     * Get all contributing factors as an array of strings.
     *
     * @return array<string>
     */
    public static function all(): array
    {
        return [
            self::INADEQUATE_TRAINING,
            self::UNSAFE_CONDITIONS,
            self::LACK_OF_PPE,
            self::COMMUNICATION_FAILURE,
            self::EQUIPMENT_FAILURE,
            self::PROCEDURAL_VIOLATION,
            self::POOR_VISIBILITY,
            self::TIME_PRESSURE,
        ];
    }

    /**
     * Get contributing factors as key-value pairs for frontend.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            'inadequate_training' => self::INADEQUATE_TRAINING,
            'unsafe_conditions' => self::UNSAFE_CONDITIONS,
            'lack_of_ppe' => self::LACK_OF_PPE,
            'communication_failure' => self::COMMUNICATION_FAILURE,
            'equipment_failure' => self::EQUIPMENT_FAILURE,
            'procedural_violation' => self::PROCEDURAL_VIOLATION,
            'poor_visibility' => self::POOR_VISIBILITY,
            'time_pressure' => self::TIME_PRESSURE,
        ];
    }
}
