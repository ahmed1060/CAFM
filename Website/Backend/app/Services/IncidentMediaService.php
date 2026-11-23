<?php

namespace App\Services;

use App\Repositories\IncidentMediaRepository;

class IncidentMediaService extends BaseService
{
    public function __construct(
        private IncidentMediaRepository $incidentMediaRepository
    ) {
        parent::__construct($incidentMediaRepository);
    }
}
