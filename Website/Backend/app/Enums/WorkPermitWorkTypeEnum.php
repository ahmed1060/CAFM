<?php

namespace App\Enums;

class WorkPermitWorkTypeEnum
{
    public const HOT_WORK = 1;
    public const CONFINED_SPACE_ENTRY = 2;
    public const WORKING_AT_HEIGHTS = 3;
    public const ELECTRICAL_WORK = 4;
    public const EXCAVATION = 5;
    public const CHEMICAL_HANDLING = 6;
    public const HEAVY_LIFTING = 7;
    public const GENERAL_MAINTENANCE = 8;

    public static function all(): array
    {
        return [
            self::HOT_WORK,
            self::CONFINED_SPACE_ENTRY,
            self::WORKING_AT_HEIGHTS,
            self::ELECTRICAL_WORK,
            self::EXCAVATION,
            self::CHEMICAL_HANDLING,
            self::HEAVY_LIFTING,
            self::GENERAL_MAINTENANCE,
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
            self::HOT_WORK => 'Hot Work',
            self::CONFINED_SPACE_ENTRY => 'Confined Space Entry',
            self::WORKING_AT_HEIGHTS => 'Working at Heights',
            self::ELECTRICAL_WORK => 'Electrical Work',
            self::EXCAVATION => 'Excavation',
            self::CHEMICAL_HANDLING => 'Chemical Handling',
            self::HEAVY_LIFTING => 'Heavy Lifting',
            self::GENERAL_MAINTENANCE => 'General Maintenance',
        ];
    }
}
