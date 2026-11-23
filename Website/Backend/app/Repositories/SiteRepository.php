<?php

namespace App\Repositories;

use App\Models\Site;

class SiteRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return Site::class;
    }
}
