<?php

namespace App\Repositories;

use App\Models\Zone;

class ZoneRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return Zone::class;
    }
}
