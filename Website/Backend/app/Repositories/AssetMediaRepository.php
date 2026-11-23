<?php

namespace App\Repositories;

use App\Models\AssetMedia;

class AssetMediaRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return AssetMedia::class;
    }
}
