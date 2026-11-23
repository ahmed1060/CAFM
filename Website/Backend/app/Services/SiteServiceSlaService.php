<?php

namespace App\Services;

use App\Repositories\SiteServiceSlaRepository;

class SiteServiceSlaService extends BaseService
{
    /**
     * SiteServiceSlaService constructor.
     */
    public function __construct(
        private SiteServiceSlaRepository $siteServiceSlaRepository
    ) {
        parent::__construct($siteServiceSlaRepository);
    }

    /**
     * Get SLA configuration for given site, service, and priority.
     */
    public function getForSiteAndServiceAndPriority(int $siteId, string $serviceType, string $priority)
    {
        return $this->siteServiceSlaRepository->findFirst([
            'site_id' => $siteId,
            'service_type' => $serviceType,
            'priority' => $priority,
        ]);
    }
}
