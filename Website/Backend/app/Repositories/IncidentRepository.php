<?php

namespace App\Repositories;

use App\Models\Incident;

class IncidentRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return Incident::class;
    }
}
