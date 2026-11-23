<?php

namespace App\Repositories;

use App\Models\PpmPlan;

class PpmPlanRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return PpmPlan::class;
    }
}

