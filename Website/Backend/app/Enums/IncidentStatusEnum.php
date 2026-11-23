<?php

namespace App\Enums;

class IncidentStatusEnum
{
    public const REPORTED = 1;
    public const INVESTIGATING = 2;
    public const RESOLVED = 3;
    public const CLOSED = 4;

    public static function all(): array
    {
        return [
            self::REPORTED,
            self::INVESTIGATING,
            self::RESOLVED,
            self::CLOSED,
        ];
    }

    public static function getConstants(): array
    {
        return self::all();
    }

    /**
     * Labels for dropdown/display (value => label).
     *
     * @return array<int, string>
     */
    public static function labels(): array
    {
        return [
            self::REPORTED => 'Reported',
            self::INVESTIGATING => 'Investigating',
            self::RESOLVED => 'Resolved',
            self::CLOSED => 'Closed',
        ];
    }
}
