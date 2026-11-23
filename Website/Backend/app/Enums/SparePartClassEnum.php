<?php

namespace App\Enums;

class SparePartClassEnum
{
    /** Open PPMs that have at least one spare part. */
    public const WITH = 1;

    /** Open PPMs that have no spare parts. */
    public const WITHOUT = 2;

    public static function all(): array
    {
        return [
            self::WITH,
            self::WITHOUT,
        ];
    }

    public static function labels(): array
    {
        return [
            self::WITH => 'With spare parts',
            self::WITHOUT => 'Without spare parts',
        ];
    }
}
