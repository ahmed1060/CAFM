<?php

namespace App\Support;

use App\Enums\AssetCategoryLevelEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Checklist;
use App\Models\WorkPermit;
use Illuminate\Support\Collection;

class AssetCategoryHierarchy
{
    /** Deepest tree walked; the real tree has three levels. */
    private const MAX_DEPTH = 10;

    /**
     * Category ID plus all descendant category IDs. P1-33 (INT-03): walked level by level with a
     * visited set and a depth cap, so a bad parent link can't loop forever.
     *
     * @return array<int, int>
     */
    public static function categoryIdsWithDescendants(int $categoryId): array
    {
        $ids = [$categoryId => true];
        $frontier = [$categoryId];

        for ($depth = 0; $frontier !== [] && $depth < self::MAX_DEPTH; $depth++) {
            $children = AssetCategory::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $frontier = [];
            foreach ($children as $childId) {
                if (! isset($ids[$childId])) {
                    $ids[$childId] = true;
                    $frontier[] = $childId;
                }
            }
        }

        return array_keys($ids);
    }

    /**
     * P1-33 (INT-03): where a category may sit. A top category has no parent; a sub category
     * sits under a category and a type under a sub category. A category can't move under
     * itself or one of its own children, and one that has children keeps its level.
     *
     * @return array<string, string> field => message, empty when the placement is fine
     */
    public static function placementProblems(?AssetCategory $category, ?int $parentId, ?int $level): array
    {
        if ($level === null || ! in_array($level, AssetCategoryLevelEnum::all(), true)) {
            return ['level' => 'Choose a level.'];
        }

        if ($category !== null && $parentId !== null
            && in_array($parentId, self::categoryIdsWithDescendants((int) $category->id), true)) {
            return ['parent_id' => 'A category can\'t be placed under itself or one of its own children.'];
        }

        if ($parentId === null) {
            if ($level !== AssetCategoryLevelEnum::CATEGORY) {
                return ['parent_id' => 'Choose the parent of this sub category or type.'];
            }
        } else {
            $parentLevel = AssetCategory::query()->whereKey($parentId)->value('level');
            if ($parentLevel === null || (int) $parentLevel + 1 !== $level) {
                return ['level' => 'The level must be one below its parent: a sub category under a category, a type under a sub category.'];
            }
        }

        if ($category !== null && $category->level !== null && (int) $category->level !== $level
            && $category->children()->exists()) {
            return ['level' => 'A category that has sub categories or types keeps its level.'];
        }

        return [];
    }

    /**
     * P1-33 (INT-25): the category, sub category and type picked for an asset or checklist
     * must each be of their own level and sit under one another.
     *
     * @return array<string, string> field => message
     */
    public static function chainProblems(?int $categoryId, ?int $subCategoryId, ?int $typeId): array
    {
        $ids = array_values(array_filter([$categoryId, $subCategoryId, $typeId], fn ($id) => $id !== null));
        if ($ids === []) {
            return [];
        }

        $rows = AssetCategory::query()->whereIn('id', $ids)->get(['id', 'parent_id', 'level'])->keyBy('id');
        $problems = [];

        foreach ([
            'category_id' => [$categoryId, AssetCategoryLevelEnum::CATEGORY, 'category'],
            'sub_category_id' => [$subCategoryId, AssetCategoryLevelEnum::SUB_CATEGORY, 'sub category'],
            'type_id' => [$typeId, AssetCategoryLevelEnum::TYPE, 'type'],
        ] as $field => [$id, $level, $label]) {
            if ($id !== null && (int) ($rows[$id]->level ?? 0) !== $level) {
                $problems[$field] = "The selected {$label} is not a {$label}.";
            }
        }

        if ($problems !== []) {
            return $problems;
        }

        $parentOf = fn (?int $id) => $id !== null && $rows->has($id) && $rows[$id]->parent_id !== null
            ? (int) $rows[$id]->parent_id
            : null;

        if ($subCategoryId !== null && $categoryId !== null && $parentOf($subCategoryId) !== $categoryId) {
            $problems['sub_category_id'] = 'The selected sub category is not under the selected category.';
        }

        if ($typeId !== null && $subCategoryId !== null && $parentOf($typeId) !== $subCategoryId) {
            $problems['type_id'] = 'The selected type is not under the selected sub category.';
        }

        if ($typeId !== null && $subCategoryId === null && $categoryId !== null) {
            $typeParent = $parentOf($typeId);
            $grandParent = $typeParent !== null
                ? AssetCategory::query()->whereKey($typeParent)->value('parent_id')
                : null;
            if ($grandParent === null || (int) $grandParent !== $categoryId) {
                $problems['type_id'] = 'The selected type is not under the selected category.';
            }
        }

        return $problems;
    }

    /**
     * P1-33 (INT-03): what still uses a category or anything under it.
     *
     * @return array{assets: int, checklists: int, work_permits: int}
     */
    public static function usage(int $categoryId): array
    {
        $ids = self::categoryIdsWithDescendants($categoryId);

        return [
            'assets' => Asset::query()->whereIn('category_id', $ids)->count(),
            'checklists' => Checklist::query()->whereIn('category_id', $ids)->count(),
            'work_permits' => WorkPermit::query()->whereIn('asset_category_id', $ids)->count(),
        ];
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
