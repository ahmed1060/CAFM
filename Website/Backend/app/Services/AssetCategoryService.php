<?php

namespace App\Services;

use App\Models\AssetCategory;
use App\Repositories\AssetCategoryRepository;
use App\Support\AssetCategoryHierarchy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
        // P1-33 (INT-03): a category that assets, checklists or work permits still use, directly
        // or through a sub category or type under it, can't be deleted.
        $usage = array_filter(AssetCategoryHierarchy::usage((int) $model->id));
        if ($usage !== []) {
            $parts = [];
            foreach ($usage as $what => $count) {
                $parts[] = $count . ' ' . str_replace('_', ' ', $what);
            }

            throw ValidationException::withMessages([
                'category' => 'This category is still in use (' . implode(', ', $parts) . '). Move or delete those first.',
            ]);
        }

        // P1-27 (BE-20): the whole tree goes, or nothing does.
        DB::transaction(function () use ($model, $force_delete) {
            $visited = [];
            $this->deleteTree($model, $force_delete, $visited);
        });
    }

    /**
     * @param  array<int, true>  $visited  guards against a bad parent link looping forever
     */
    private function deleteTree(AssetCategory $model, bool $force_delete, array &$visited): void
    {
        if (isset($visited[(int) $model->id])) {
            return;
        }
        $visited[(int) $model->id] = true;

        foreach ($model->children()->get() as $child) {
            $this->deleteTree($child, $force_delete, $visited);
        }

        parent::delete($model, $force_delete);
    }
}
