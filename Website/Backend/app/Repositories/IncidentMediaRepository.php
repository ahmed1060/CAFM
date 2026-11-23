<?php

namespace App\Repositories;

use App\Models\IncidentMedia;

class IncidentMediaRepository extends BaseRepository
{
    public function model(): string
    {
        return IncidentMedia::class;
    }
}
