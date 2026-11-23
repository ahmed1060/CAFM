<?php

namespace App\Repositories;

use App\Models\MaintenanceTask;

class MaintenanceTaskRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return MaintenanceTask::class;
    }
}
