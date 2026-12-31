<?php

namespace App\Enums;

/**
 * V7 S3: where a spare part on a work order stands. requested -> approved -> issued -> used,
 * or rejected (from requested) / cancelled (from requested, by the requester).
 */
class WorkOrderPartStatusEnum
{
    public const REQUESTED = 1;

    public const APPROVED = 2;

    public const ISSUED = 3;

    public const USED = 4;

    public const REJECTED = 5;

    public const CANCELLED = 6;

    /** @return list<int> */
    public static function all(): array
    {
        return [self::REQUESTED, self::APPROVED, self::ISSUED, self::USED, self::REJECTED, self::CANCELLED];
    }

    /** Parts that count on the order: everything except rejected and cancelled. @return list<int> */
    public static function live(): array
    {
        return [self::REQUESTED, self::APPROVED, self::ISSUED, self::USED];
    }

    /** @return array<int, string> */
    public static function labels(): array
    {
        return [
            self::REQUESTED => 'Requested',
            self::APPROVED => 'Approved',
            self::ISSUED => 'Issued',
            self::USED => 'Used',
            self::REJECTED => 'Rejected',
            self::CANCELLED => 'Cancelled',
        ];
    }

    public static function label(int $status): string
    {
        return self::labels()[$status] ?? '';
    }
}
