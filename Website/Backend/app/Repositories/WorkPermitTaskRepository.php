<?php

namespace App\Repositories;

use App\Models\WorkPermitTask;

class WorkPermitTaskRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return WorkPermitTask::class;
    }
}
