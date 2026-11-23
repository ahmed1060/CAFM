<?php

namespace App\Repositories;

use App\Models\SiteServiceSla;

class SiteServiceSlaRepository extends BaseRepository
{
    /**
     * Get the model class name.
     */
    public function model(): string
    {
        return SiteServiceSla::class;
    }
}
