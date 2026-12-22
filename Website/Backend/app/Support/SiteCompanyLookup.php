<?php

namespace App\Support;

use App\Models\Site;

/**
 * P1-39 (PERF-14): the company of a site, read once per request or queued job. Bound as a scoped
 * service, so the map is thrown away between requests and jobs.
 */
class SiteCompanyLookup
{
    /** @var array<int, int|null> */
    private array $companyIds = [];

    public function companyId(int $siteId): ?int
    {
        if (! array_key_exists($siteId, $this->companyIds)) {
            $companyId = Site::query()->whereKey($siteId)->value('company_id');
            $this->companyIds[$siteId] = $companyId !== null ? (int) $companyId : null;
        }

        return $this->companyIds[$siteId];
    }
}
