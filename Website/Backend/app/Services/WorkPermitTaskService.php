<?php

namespace App\Services;

use App\Repositories\WorkPermitTaskRepository;

class WorkPermitTaskService extends BaseService
{
    /**
     * Work permit task service constructor.
     *
     * @param  \App\Repositories\WorkPermitTaskRepository $workPermitTaskRepository
     */
    public function __construct(
        private WorkPermitTaskRepository $workPermitTaskRepository
    ) {
        parent::__construct($workPermitTaskRepository);
    }
}
