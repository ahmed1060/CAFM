<?php

namespace App\Enums;

class AssetCategoryLevelEnum
{
    public const CATEGORY = 1;
    public const SUB_CATEGORY = 2;
    public const TYPE = 3;

    public static function all(): array
    {
        return [
            self::CATEGORY,
            self::SUB_CATEGORY,
            self::TYPE,
        ];
    }

    public static function getConstants(): array
    {
        return self::all();
    }

    /**
     * Labels for display (value => label).
     *
     * @return array<int, string>
     */
    public static function labels(): array
    {
        return [
            self::CATEGORY => 'Category',
            self::SUB_CATEGORY => 'Sub Category',
            self::TYPE => 'Type',
        ];
    }
}

