<?php

namespace App\Enums;

class WorkOrderStatusEnum
{
    public const SUBMITTED = 1;
    public const ASSIGNED = 2;
    public const RESPONDING = 3;
    public const IN_PROGRESS = 4;
    public const ON_HOLD = 5;
    public const PENDING_REVIEW = 6;
    public const REASSIGNED = 7;
    public const CLOSED = 8;
    public const OVERDUE = 9;

    public static function all(): array
    {
        return [
            self::SUBMITTED,
            self::ASSIGNED,
            self::RESPONDING,
            self::IN_PROGRESS,
            self::ON_HOLD,
            self::PENDING_REVIEW,
            self::REASSIGNED,
            self::CLOSED,
            self::OVERDUE,
        ];
    }

    public static function getConstants(): array
    {
        return self::all();
    }

    /** Statuses that count as "open" for the Open Requests tab. */
    public static function openStatuses(): array
    {
        return [
            self::ASSIGNED,
            self::RESPONDING,
            self::IN_PROGRESS,
            self::REASSIGNED,
        ];
    }

    /** Statuses of a PPM that is still open: the Open PPMs list, its export and the dashboard cards. */
    public static function openPpmStatuses(): array
    {
        return [
            self::SUBMITTED,
            self::ASSIGNED,
            self::RESPONDING,
            self::IN_PROGRESS,
            self::ON_HOLD,
        ];
    }

    /**
     * Human-readable labels for API / UI (value => label).
     *
     * @return array<int, string>
     */
    public static function labels(): array
    {
        return [
            self::SUBMITTED => 'Submitted',
            self::ASSIGNED => 'Assigned',
            self::RESPONDING => 'Responding',
            self::IN_PROGRESS => 'In progress',
            self::ON_HOLD => 'On hold',
            self::PENDING_REVIEW => 'Pending review',
            self::REASSIGNED => 'Reassigned',
            self::CLOSED => 'Closed',
            self::OVERDUE => 'Overdue',
        ];
    }
}
