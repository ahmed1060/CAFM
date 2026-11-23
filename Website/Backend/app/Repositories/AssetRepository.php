<?php

namespace App\Repositories;

use App\Models\Asset;

class AssetRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return Asset::class;
    }
}
