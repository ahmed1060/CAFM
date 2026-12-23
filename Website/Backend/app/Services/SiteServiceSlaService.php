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
     * Get SLA configuration for given site, department, and priority (P1-31: SLAs are per department).
     */
    public function getForSiteAndDepartmentAndPriority(int $siteId, int $departmentId, int $priority)
    {
        return $this->siteServiceSlaRepository->findFirst([
            'site_id' => $siteId,
            'department_id' => $departmentId,
            'priority' => $priority,
        ]);
    }
}
