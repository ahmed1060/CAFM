<?php

namespace App\Enums;

class NotificationStatusEnum
{
    public const INVISIBLE = 0;
    public const VISIBLE = 1;

    public static function all(): array
    {
        return [
            self::INVISIBLE,
            self::VISIBLE,
        ];
    }
}
