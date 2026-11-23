<?php

namespace App\Repositories;

use App\Models\Building;

class BuildingRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return Building::class;
    }
}
