<?php

namespace App\Enums;

/**
 * Level of an industrial asset: Machine -> Unit -> Component.
 * A machine has no parent; a unit's parent is a machine; a component's parent is a machine or a unit.
 */
class IndustrialLevelEnum
{
    public const MACHINE = 1;
    public const UNIT = 2;
    public const COMPONENT = 3;

    public static function all(): array
    {
        return [self::MACHINE, self::UNIT, self::COMPONENT];
    }

    public static function labels(): array
    {
        return [
            self::MACHINE => 'Machine',
            self::UNIT => 'Unit',
            self::COMPONENT => 'Component',
        ];
    }

    /**
     * Levels a parent may have, per child level.
     *
     * @return array<int, array<int>>
     */
    public static function allowedParentLevels(): array
    {
        return [
            self::MACHINE => [],
            self::UNIT => [self::MACHINE],
            self::COMPONENT => [self::MACHINE, self::UNIT],
        ];
    }
}
