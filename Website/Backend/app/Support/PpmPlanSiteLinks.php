<?php

namespace App\Support;

use App\Models\Asset;
use App\Models\Checklist;
use Illuminate\Validation\ValidationException;

/**
 * P1-33 (INT-02, plan 1.E step 2): a PPM plan belongs to one site, and its assets and
 * checklists must be offered at that site. The site is only known after the plan's site is resolved,
 * so this runs after the form request, like PpmPlanDepartment.
 */
final class PpmPlanSiteLinks
{
    /**
     * @param  list<int>  $assetIds
     * @param  list<int>  $checklistIds
     * @return array<string, string> field => message, empty when everything is fine
     */
    public static function problems(?int $siteId, array $assetIds, array $checklistIds): array
    {
        if ($siteId === null) {
            return ['site_id' => 'Choose the site of this plan.'];
        }

        $problems = [];

        $assetIds = self::ids($assetIds);
        if ($assetIds !== [] && self::matching(Asset::query(), $assetIds, $siteId) !== count($assetIds)) {
            $problems['asset_ids'] = 'Every asset must be at the plan\'s site.';
        }

        $checklistIds = self::ids($checklistIds);
        if ($checklistIds !== [] && count(self::checklistsAtSite($checklistIds, $siteId)) !== count($checklistIds)) {
            $problems['checklist_ids'] = 'Every checklist must be offered at the plan\'s site.';
        }

        return $problems;
    }

    /**
     * @param  list<int>  $assetIds
     * @param  list<int>  $checklistIds
     */
    public static function assert(?int $siteId, array $assetIds, array $checklistIds): void
    {
        $problems = self::problems($siteId, $assetIds, $checklistIds);

        if ($problems !== []) {
            throw ValidationException::withMessages($problems);
        }
    }

    /**
     * P1-34 (INT-16): the asset ids among these that none of the checklists covers. Such an
     * asset would get PPM work orders with no tasks.
     *
     * @param  list<int>  $assetIds
     * @param  list<int>  $checklistIds
     * @return list<int>
     */
    public static function uncoveredAssetIds(array $assetIds, array $checklistIds): array
    {
        $assetIds = self::ids($assetIds);
        if ($assetIds === []) {
            return [];
        }

        $checklists = Checklist::query()->whereIn('id', self::ids($checklistIds))->get(['id', 'category_id', 'asset_id']);

        return Asset::query()
            ->whereIn('id', $assetIds)
            ->get(['id', 'category_id'])
            ->reject(fn (Asset $asset) => $checklists->contains(
                fn (Checklist $checklist) => AssetCategoryHierarchy::checklistAppliesToAsset($checklist, $asset)
            ))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $assetIds
     * @param  list<int>  $checklistIds
     */
    public static function assertAssetsCovered(array $assetIds, array $checklistIds): void
    {
        $uncovered = self::uncoveredAssetIds($assetIds, $checklistIds);
        if ($uncovered !== []) {
            throw ValidationException::withMessages([
                'asset_ids' => 'Every asset needs a checklist in this plan that covers it. Not covered: '
                    .count($uncovered).' asset(s).',
            ]);
        }
    }

    /**
     * The ids among these that are at the site (used by the import and the generator).
     *
     * @param  list<int>  $checklistIds
     * @return list<int>
     */
    public static function checklistsAtSite(array $checklistIds, int $siteId): array
    {
        // A checklist can be offered at several sites (checklist_site).
        return Checklist::query()
            ->whereIn('id', self::ids($checklistIds))
            ->whereHas('sites', fn ($sites) => $sites->where('sites.id', $siteId))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return list<int>
     */
    private static function ids(array $ids): array
    {
        return array_values(array_unique(array_map('intval', $ids)));
    }

    private static function matching($query, array $ids, int $siteId): int
    {
        return $query->whereIn('id', $ids)->where('site_id', $siteId)->count();
    }
}
