<?php

namespace App\Support;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Checklist;
use Illuminate\Support\Collection;

class AssetCategoryHierarchy
{
    /**
     * Category ID plus all descendant category IDs (recursive).
     *
     * @return array<int, int>
     */
    public static function categoryIdsWithDescendants(int $categoryId): array
    {
        $ids = [$categoryId];

        $children = AssetCategory::query()
            ->where('parent_id', $categoryId)
            ->pluck('id');

        foreach ($children as $childId) {
            $ids = array_merge($ids, self::categoryIdsWithDescendants((int) $childId));
        }

        return array_values(array_unique($ids));
    }

    /**
     * Whether a checklist applies to an asset (direct asset link or category scope).
     */
    public static function checklistAppliesToAsset(Checklist $checklist, Asset $asset): bool
    {
        if ($checklist->asset_id !== null) {
            return (int) $checklist->asset_id === (int) $asset->id;
        }

        if ($checklist->category_id === null || $asset->category_id === null) {
            return false;
        }

        $scopeIds = self::categoryIdsWithDescendants((int) $checklist->category_id);

        return in_array((int) $asset->category_id, $scopeIds, true);
    }

    /**
     * Resolve asset IDs covered by the given checklists.
     *
     * @param  array<int, Checklist>|Collection<int, Checklist>  $checklists
     * @return array<int, int>
     */
    public static function assetIdsForChecklists(array|Collection $checklists, ?int $siteId = null): array
    {
        $checklists = $checklists instanceof Collection ? $checklists : collect($checklists);

        $assetIds = $checklists
            ->whereNotNull('asset_id')
            ->pluck('asset_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $categoryIds = [];
        foreach ($checklists->whereNotNull('category_id')->pluck('category_id')->unique() as $categoryId) {
            $categoryIds = array_merge($categoryIds, self::categoryIdsWithDescendants((int) $categoryId));
        }

        $categoryIds = array_values(array_unique($categoryIds));

        if ($categoryIds !== []) {
            $query = Asset::query()->whereIn('category_id', $categoryIds);
            if ($siteId !== null) {
                $query->where('site_id', $siteId);
            }

            $assetIds = array_merge($assetIds, $query->pluck('id')->map(fn ($id) => (int) $id)->all());
        }

        if ($assetIds === []) {
            return [];
        }

        $uniqueIds = array_values(array_unique($assetIds));

        if ($siteId === null) {
            return $uniqueIds;
        }

        return Asset::query()
            ->whereIn('id', $uniqueIds)
            ->where('site_id', $siteId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }
}
