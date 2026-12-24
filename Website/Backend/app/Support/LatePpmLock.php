<?php

namespace App\Support;

use App\Models\Company;

/**
 * Whether a company stops late PPMs from being assigned (companies.lock_late_ppm_assignment).
 *
 * Remembered for the request, so a list of PPMs asks once per company. The company is never loaded
 * onto the order's site: the API would then return its settings to everyone who reads the list.
 */
class LatePpmLock
{
    /** @var array<int, bool> */
    private array $locks = [];

    public function __construct(private SiteCompanyLookup $companies)
    {
    }

    public function appliesToSite(?int $siteId): bool
    {
        $companyId = $siteId !== null ? $this->companies->companyId($siteId) : null;
        if ($companyId === null) {
            return false;
        }

        return $this->locks[$companyId] ??= (bool) Company::query()
            ->withTrashed()
            ->whereKey($companyId)
            ->value('lock_late_ppm_assignment');
    }
}
