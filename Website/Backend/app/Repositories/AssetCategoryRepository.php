<?php

namespace App\Repositories;

use App\Models\AssetCategory;

class AssetCategoryRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return AssetCategory::class;
    }
}

