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

    /**
     * Labels for API / UI (value => label).
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::A => 'A',
            self::B => 'B',
            self::C => 'C',
        ];
    }
}
