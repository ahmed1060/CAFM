<?php

namespace App\Services;

use App\Models\Zone;
use App\Repositories\ZoneRepository;

class ZoneService extends BaseService
{
    /**
     * Zone service constructor.
     *
     * @param  \App\Repositories\ZoneRepository $zoneRepository
     */
    public function __construct(
        private ZoneRepository $zoneRepository
    ) {
        parent::__construct($zoneRepository);
    }
}
