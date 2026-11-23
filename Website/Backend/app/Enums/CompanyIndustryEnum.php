<?php

namespace App\Enums;

class CompanyIndustryEnum
{
    public const MANUFACTURING_LOGISTICS = 1;
    public const SUPPLY_CHAIN_WAREHOUSING = 2;
    public const REAL_ESTATE_COMMERCIAL = 3;
    public const MANUFACTURING = 4;
    public const INTERNATIONAL_TRADE_LOGISTICS = 5;

    public static function all(): array
    {
        return [
            self::MANUFACTURING_LOGISTICS,
            self::SUPPLY_CHAIN_WAREHOUSING,
            self::REAL_ESTATE_COMMERCIAL,
            self::MANUFACTURING,
            self::INTERNATIONAL_TRADE_LOGISTICS,
        ];
    }

    public static function getConstants(): array
    {
        return self::all();
    }

    /** Labels for API (id + name). Maps integer enum values to display names. */
    public static function labels(): array
    {
        return [
            self::MANUFACTURING_LOGISTICS => 'Manufacturing & Logistics',
            self::SUPPLY_CHAIN_WAREHOUSING => 'Supply Chain & Warehousing',
            self::REAL_ESTATE_COMMERCIAL => 'Real Estate & Commercial',
            self::MANUFACTURING => 'Manufacturing',
            self::INTERNATIONAL_TRADE_LOGISTICS => 'International Trade & Logistics',
        ];
    }

    /** List for dropdowns: [['id' => 1, 'name' => 'Manufacturing & Logistics'], ...] */
    public static function listForApi(): array
    {
        $labels = self::labels();
        $result = [];
        foreach (self::all() as $value) {
            $result[] = ['id' => $value, 'name' => $labels[$value] ?? $value];
        }

        return $result;
    }
}
