<?php

namespace App\Enums;

class ServiceClassEnum
{
    public const SOFT = 1;
    public const HARD = 2;

    public static function all(): array
    {
        return [
            self::SOFT,
            self::HARD,
        ];
    }

    public static function labels(): array
    {
        return [
            self::SOFT => 'Soft',
            self::HARD => 'Hard',
        ];
    }
}
