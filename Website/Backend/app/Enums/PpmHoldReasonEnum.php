<?php

namespace App\Enums;

/**
 * Why a PPM is on hold (docs/CONCEPT-CHANGES.md, CC-23).
 *
 * Two reasons only (Moez, 24 Dec): a spare part stops the PPM's time on its own; "other"
 * waits for a supervisor, and the time keeps running until one approves. The remarks say why.
 */
final class PpmHoldReasonEnum
{
    public const SPARE_PART = 'spare_part';

    public const OTHER = 'other';

    /** The most days ahead a hold may be expected to last. */
    public const MAX_DAYS = 90;

    private const LABELS = [
        self::SPARE_PART => ['en' => 'Waiting for a spare part', 'ar' => 'في انتظار قطعة غيار'],
        self::OTHER => ['en' => 'Other reason', 'ar' => 'سبب آخر'],
    ];

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(self::LABELS);
    }

    public static function freezesAtOnce(string $reason): bool
    {
        return $reason === self::SPARE_PART;
    }

    /** @return array{en: string, ar: string} */
    public static function label(string $reason): array
    {
        return self::LABELS[$reason] ?? self::LABELS[self::OTHER];
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        return array_map(fn (array $label): string => $label['en'], self::LABELS);
    }

    /** @return array<string, string> */
    public static function labelsAr(): array
    {
        return array_map(fn (array $label): string => $label['ar'], self::LABELS);
    }
}
