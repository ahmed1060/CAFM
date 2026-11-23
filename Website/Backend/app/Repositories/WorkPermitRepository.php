<?php

namespace App\Repositories;

use App\Models\WorkPermit;

class WorkPermitRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return WorkPermit::class;
    }
}
