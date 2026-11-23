<?php

namespace App\Services;

use App\Repositories\MaintenanceTaskRepository;

class MaintenanceTaskService extends BaseService
{
    /**
     * Maintenance task service constructor.
     *
     * @param  \App\Repositories\MaintenanceTaskRepository $maintenanceTaskRepository
     */
    public function __construct(
        private MaintenanceTaskRepository $maintenanceTaskRepository
    ) {
        parent::__construct($maintenanceTaskRepository);
    }
}
