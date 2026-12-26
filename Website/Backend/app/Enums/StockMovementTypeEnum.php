<?php

namespace App\Enums;

/** Warehouse (step 5.1): why the stock of a part changed. */
class StockMovementTypeEnum
{
    /** New parts came in, from a supplier. */
    public const RECEIVE = 1;

    /** Taken out for a work order. */
    public const ISSUE = 2;

    /** Issued to a work order, not used, and back on the shelf. */
    public const RETURN = 3;

    /** The shelf was counted, or a number was corrected. */
    public const COUNT = 4;

    /** Moved between two sites (part 5 of the warehouse; nothing writes them yet). */
    public const TRANSFER_IN = 5;

    public const TRANSFER_OUT = 6;

    /** @return list<int> */
    public static function all(): array
    {
        return [self::RECEIVE, self::ISSUE, self::RETURN, self::COUNT, self::TRANSFER_IN, self::TRANSFER_OUT];
    }

    /** @return array<int, string> */
    public static function labels(): array
    {
        return [
            self::RECEIVE => 'Received',
            self::ISSUE => 'Issued',
            self::RETURN => 'Returned',
            self::COUNT => 'Counted',
            self::TRANSFER_IN => 'Transferred in',
            self::TRANSFER_OUT => 'Transferred out',
        ];
    }

    /** @return array<int, string> */
    public static function labelsAr(): array
    {
        return [
            self::RECEIVE => 'استلام',
            self::ISSUE => 'صرف',
            self::RETURN => 'مرتجع',
            self::COUNT => 'جرد',
            self::TRANSFER_IN => 'تحويل وارد',
            self::TRANSFER_OUT => 'تحويل صادر',
        ];
    }

    public static function label(int $type): string
    {
        return self::labels()[$type] ?? '';
    }
}
