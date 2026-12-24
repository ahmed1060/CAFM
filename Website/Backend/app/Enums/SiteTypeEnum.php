<?php

namespace App\Enums;

class SiteTypeEnum
{
    public const MALL = 1;
    public const HOSPITAL = 2;
    public const RESIDENTIAL = 3;
    public const COMMERCIAL = 4;
    public const INDUSTRIAL = 5;
    public const EDUCATIONAL = 6;
    public const OFFICE = 7;

    public static function all(): array
    {
        return [
            self::MALL,
            self::HOSPITAL,
            self::RESIDENTIAL,
            self::COMMERCIAL,
            self::INDUSTRIAL,
            self::EDUCATIONAL,
            self::OFFICE,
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
            self::MALL => 'Mall',
            self::HOSPITAL => 'Hospital',
            self::RESIDENTIAL => 'Residential',
            self::COMMERCIAL => 'Commercial',
            self::INDUSTRIAL => 'Industrial',
            self::EDUCATIONAL => 'Educational',
            self::OFFICE => 'Office',
        ];
    }
}
