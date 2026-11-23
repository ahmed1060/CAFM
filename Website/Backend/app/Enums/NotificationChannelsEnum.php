<?php

namespace App\Enums;

class NotificationChannelsEnum
{
    public const DATABASE = 1;
    public const EMAIL = 2;
    public const APP = 5;

    public static function all(): array
    {
        return [
            self::DATABASE,
            self::EMAIL,
            self::APP,
        ];
    }
}
