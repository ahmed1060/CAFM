<?php

namespace App\Repositories;

use App\Models\Floor;

class FloorRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return Floor::class;
    }
}
