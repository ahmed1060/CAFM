<?php

namespace App\Enums;

class OpenPpmStatusEnum
{
    public const PENDING_ASSIGNMENT = 1;
    public const ASSIGNED = 2;
    public const IN_PROGRESS = 3;
    public const COMPLETED = 4;
    public const OVERDUE = 5;

    public static function all(): array
    {
        return [
            self::PENDING_ASSIGNMENT,
            self::ASSIGNED,
            self::IN_PROGRESS,
            self::COMPLETED,
            self::OVERDUE,
        ];
    }

    public static function getConstants(): array
    {
        return self::all();
    }

    /**
     * Get human-readable label for a status (for API/UI).
     */
    public static function label(int $value): string
    {
        return match ($value) {
            self::PENDING_ASSIGNMENT => 'Pending Assignment',
            self::ASSIGNED => 'Assigned',
            self::IN_PROGRESS => 'In Progress',
            self::COMPLETED => 'Completed',
            self::OVERDUE => 'Overdue',
            default => 'Unknown',
        };
    }

    /**
     * Get all statuses as [value => label] for dropdowns.
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::all() as $value) {
            $options[$value] = self::label($value);
        }
        return $options;
    }
}
