<?php

namespace App\Enums;

/**
 * Criticality class of an industrial asset (A highest).
 */
class AssetCriticalityEnum
{
    public const A = 'A';
    public const B = 'B';
    public const C = 'C';

    public static function all(): array
    {
        return [self::A, self::B, self::C];
    }
}
