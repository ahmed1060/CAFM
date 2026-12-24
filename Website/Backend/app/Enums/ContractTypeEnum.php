<?php

namespace App\Enums;

class ContractTypeEnum
{
    public const STANDARD_SUPPORT = 1;
    public const PREMIUM_SUPPORT = 2;
    public const BASIC_SUPPORT = 3;
    public const CUSTOM = 4;

    public static function all(): array
    {
        return [
            self::STANDARD_SUPPORT,
            self::PREMIUM_SUPPORT,
            self::BASIC_SUPPORT,
            self::CUSTOM,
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
            self::STANDARD_SUPPORT => 'Standard Support',
            self::PREMIUM_SUPPORT => 'Premium Support',
            self::BASIC_SUPPORT => 'Basic Support',
            self::CUSTOM => 'Custom',
        ];
    }
}
