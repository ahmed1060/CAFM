<?php

namespace App\Enums;

class MediaTypeEnum
{
    public const IMAGE = 1;
    public const DOCUMENT = 2;
    public const VIDEO = 3;

    public static function all(): array
    {
        return [
            self::IMAGE,
            self::DOCUMENT,
            self::VIDEO,
        ];
    }

    public static function getConstants(): array
    {
        return self::all();
    }
}
