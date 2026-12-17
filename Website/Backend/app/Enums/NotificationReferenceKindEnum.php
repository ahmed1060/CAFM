<?php

namespace App\Enums;

class NotificationReferenceKindEnum
{
    public const CORRECTIVE_WORK_ORDER = 'corrective_work_order';
    public const OPEN_PPM_WORK_ORDER = 'open_ppm_work_order';
    /** @deprecated Use CORRECTIVE_WORK_ORDER or OPEN_PPM_WORK_ORDER instead */
    public const WORK_ORDER = 'work_order';
    public const ASSET = 'asset';
    public const SITE = 'site';
    public const USER = 'user';
    /** P1-35 (FRM-22): a new incident or an incident import opens the incident page. */
    public const INCIDENT = 'incident';
    public const OTHER = 'other';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::CORRECTIVE_WORK_ORDER,
            self::OPEN_PPM_WORK_ORDER,
            self::WORK_ORDER,
            self::ASSET,
            self::SITE,
            self::USER,
            self::INCIDENT,
            self::OTHER,
        ];
    }
}
