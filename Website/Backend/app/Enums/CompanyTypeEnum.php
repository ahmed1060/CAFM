<?php

namespace App\Enums;

class CompanyTypeEnum
{
    public const CORPORATION = 1;
    public const LLC = 2;
    public const PARTNERSHIP = 3;
    public const SOLE_PROPRIETORSHIP = 4;
    public const NON_PROFIT = 5;
    public const GOVERNMENT = 6;

    public static function all(): array
    {
        return [
            self::CORPORATION,
            self::LLC,
            self::PARTNERSHIP,
            self::SOLE_PROPRIETORSHIP,
            self::NON_PROFIT,
            self::GOVERNMENT,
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
            self::CORPORATION => 'Corporation',
            self::LLC => 'LLC',
            self::PARTNERSHIP => 'Partnership',
            self::SOLE_PROPRIETORSHIP => 'Sole Proprietorship',
            self::NON_PROFIT => 'Non-Profit',
            self::GOVERNMENT => 'Government',
        ];
    }
}
