<?php

namespace App\Enums;

/**
 * Owner decision (Dec 22): what kind of work a site holds, chosen when the site is created.
 * Named "Site domain" so it is not mixed up with the site's business type (SiteTypeEnum: Mall,
 * Hospital, ... Industrial), and like the asset's "Asset domain".
 *
 * - An Industrial asset can't be on a Facility-only site ("ده شيء اكيد").
 * - A request takes its domain from its asset, otherwise from the site; only a Both site asks.
 * - A Facility asset is allowed on every site: new industrial rules never touch Facility.
 */
class SiteDomainEnum
{
    public const FACILITY = 1;
    public const INDUSTRIAL = 2;
    public const BOTH = 3;

    /** Existing sites and sites created without a choice ("فاسيلتي"). */
    public const DEFAULT = self::FACILITY;

    public static function all(): array
    {
        return [self::FACILITY, self::INDUSTRIAL, self::BOTH];
    }

    public static function labels(): array
    {
        return [
            self::FACILITY => 'Facility',
            self::INDUSTRIAL => 'Industrial',
            self::BOTH => 'Facility and Industrial',
        ];
    }

    public static function labelsAr(): array
    {
        return [
            self::FACILITY => 'مرافق',
            self::INDUSTRIAL => 'صناعي',
            self::BOTH => 'مرافق وصناعي',
        ];
    }

    /** May an asset of this domain (AssetDomainEnum) be on a site of this domain? */
    public static function allowsAsset(int $siteDomain, int $assetDomain): bool
    {
        return $assetDomain !== AssetDomainEnum::INDUSTRIAL || $siteDomain !== self::FACILITY;
    }

    /** The request domain (AssetDomainEnum) a site gives a request with no asset; null on a Both site. */
    public static function requestDomain(int $siteDomain): ?int
    {
        return match ($siteDomain) {
            self::INDUSTRIAL => AssetDomainEnum::INDUSTRIAL,
            self::BOTH => null,
            default => AssetDomainEnum::FACILITY,
        };
    }
}
