<?php

namespace App\Services;

use App\Models\AssetCategory;
use App\Repositories\AssetCategoryRepository;

class AssetCategoryService extends BaseService
{
    /**
     * Asset category service constructor.
     *
     * @param  \App\Repositories\AssetCategoryRepository $assetCategoryRepository
     */
    public function __construct(
        private AssetCategoryRepository $assetCategoryRepository
    ) {
        parent::__construct($assetCategoryRepository);
    }

    /**
     * Soft-delete a category and every subcategory and type under it.
     *
     * The parent_id foreign key only clears children on a real DELETE, not a soft delete.
     */
    public function delete($model, bool $force_delete = false): void
    {
        $model->children()->get()->each(function (AssetCategory $child) use ($force_delete) {
            $this->delete($child, $force_delete);
        });

        parent::delete($model, $force_delete);
    }
}

