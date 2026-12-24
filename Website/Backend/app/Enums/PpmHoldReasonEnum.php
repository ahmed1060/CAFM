<?php

namespace App\Enums;

/**
 * Why a PPM is on hold (docs/CONCEPT-CHANGES.md, CC-23).
 *
 * Only a spare part stops the PPM's time on its own. Every other reason waits for a supervisor:
 * the time keeps running until one approves.
 */
final class PpmHoldReasonEnum
{
    public const SPARE_PART = 'spare_part';

    public const PRODUCTION = 'production';

    public const SITE_ACCESS = 'site_access';

    public const CONTRACTOR = 'contractor';

    public const OTHER = 'other';

    /** The most days ahead a hold may be expected to last. */
    public const MAX_DAYS = 90;

    private const LABELS = [
        self::SPARE_PART => ['en' => 'Waiting for a spare part', 'ar' => 'في انتظار قطعة غيار'],
        self::PRODUCTION => ['en' => 'Operations will not release the asset', 'ar' => 'التشغيل لا يسمح بإيقاف الأصل'],
        self::SITE_ACCESS => ['en' => 'Site closed or a permit is needed', 'ar' => 'الموقع مغلق أو يحتاج تصريحًا'],
        self::CONTRACTOR => ['en' => 'Waiting for an outside contractor', 'ar' => 'في انتظار مقاول خارجي'],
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
}
