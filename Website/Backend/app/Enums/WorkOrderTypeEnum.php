<?php

namespace App\Enums;

class WorkOrderTypeEnum
{
    public const PPM = 1;
    public const CORRECTIVE = 2;

    public static function all(): array
    {
        return [
            self::PPM,
            self::CORRECTIVE,
        ];
    }

    public static function getConstants(): array
    {
        return self::all();
    }
}
