<?php

namespace App\Services;

use App\Enums\PpmPlanStatusEnum;
use App\Models\Asset;
use App\Models\Checklist;
use App\Models\PpmPlan;
use App\Repositories\ChecklistRepository;
use App\Support\SiteAssetCategories;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ChecklistService extends BaseService
{
    public function validateAssetSite(?int $assetId, ?int $siteId): void
    {
        if ($assetId !== null && ! Asset::query()->whereKey($assetId)->where('site_id', $siteId)->exists()) {
            throw ValidationException::withMessages(['asset_id' => 'The selected asset does not belong to the site.']);
        }
    }

    /**
     * P1-33 (INT-15): after the update, the checklist is for exactly one asset or one category.
     *
     * @param  array<string, mixed>  $data
     */
    public function validateScope(Checklist $checklist, array $data): void
    {
        $assetId = array_key_exists('asset_id', $data) ? $data['asset_id'] : $checklist->asset_id;
        $categoryId = array_key_exists('category_id', $data) ? $data['category_id'] : $checklist->category_id;

        if (($assetId === null) === ($categoryId === null)) {
            throw ValidationException::withMessages([
                'category_id' => 'Choose either one asset or one category for this checklist.',
            ]);
        }
    }

    /**
     * P1-33 (owner decision 17 Dec): the sites a checklist is offered at after this save.
     * - A checklist for one asset is offered at that asset's site only.
     * - A checklist for a category is offered at the sites sent in site_ids, or at site_id,
     *   or (on update) at the sites it already has. A new one needs at least one site.
     * Every site that is added must be one the user may access (403 otherwise), and a site
     * can't be taken off while PPM plans there still use the checklist.
     *
     * @param  array<string, mixed>  $data  validated input (site_id already resolved for create)
     * @return list<int>
     */
    public function resolveSites(?Checklist $checklist, array $data): array
    {
        $assetId = array_key_exists('asset_id', $data) ? $data['asset_id'] : $checklist?->asset_id;
        $sentSiteIds = isset($data['site_ids']) && is_array($data['site_ids'])
            ? self::ids($data['site_ids'])
            : null;
        $sentSiteId = array_key_exists('site_id', $data) && $data['site_id'] !== null && $data['site_id'] !== ''
            ? (int) $data['site_id']
            : null;
        $currentSiteIds = $checklist?->siteIds() ?? [];

        if ($assetId !== null) {
            $assetSiteId = Asset::query()->whereKey((int) $assetId)->value('site_id');
            $assetSiteId = $assetSiteId !== null ? (int) $assetSiteId : null;

            if ($sentSiteId !== null) {
                $this->validateAssetSite((int) $assetId, $sentSiteId);
            }

            if ($sentSiteIds !== null && $sentSiteIds !== [$assetSiteId]) {
                throw ValidationException::withMessages([
                    'site_ids' => 'A checklist for one asset stays on that asset\'s site.',
                ]);
            }

            $siteIds = $assetSiteId !== null ? [$assetSiteId] : [];
        } elseif ($sentSiteIds !== null) {
            $siteIds = $sentSiteIds;
        } elseif ($sentSiteId !== null) {
            $siteIds = [$sentSiteId];
        } elseif ($checklist !== null) {
            $siteIds = $currentSiteIds;
        } else {
            $fallback = request()->user()?->current_site_id;
            $siteIds = $fallback !== null ? [(int) $fallback] : [];
        }

        if ($siteIds === [] && ($checklist === null || $sentSiteIds !== null)) {
            throw ValidationException::withMessages([
                'site_ids' => 'Choose at least one site for this checklist.',
            ]);
        }

        foreach (array_diff($siteIds, $currentSiteIds) as $siteId) {
            Gate::authorize('access-site', (int) $siteId);
        }

        // CC-27: a new category must be used at every site; the same category only at added sites.
        if ($assetId === null) {
            $categoryId = array_key_exists('category_id', $data) ? $data['category_id'] : $checklist?->category_id;
            $sameCategory = $checklist !== null && (int) $categoryId === (int) $checklist->category_id;
            SiteAssetCategories::assertOffered(
                $categoryId !== null ? (int) $categoryId : null,
                array_values($sameCategory ? array_diff($siteIds, $currentSiteIds) : $siteIds)
            );
        }

        if ($checklist !== null) {
            $this->assertRemovedSitesUnused($checklist, array_values(array_diff($currentSiteIds, $siteIds)));
        }

        sort($siteIds);

        return $siteIds;
    }

    /**
     * Offer the checklist at exactly these sites; site_id keeps the first.
     *
     * @param  list<int>  $siteIds
     */
    public function syncSites(Checklist $checklist, array $siteIds): Checklist
    {
        $checklist->sites()->sync($siteIds);

        $firstSiteId = $siteIds[0] ?? null;
        if ((int) $checklist->site_id !== (int) $firstSiteId || ($checklist->site_id === null) !== ($firstSiteId === null)) {
            $checklist = $this->update($checklist, ['site_id' => $firstSiteId]);
        }

        return $checklist;
    }

    /**
     * @param  list<int>  $removedSiteIds
     */
    private function assertRemovedSitesUnused(Checklist $checklist, array $removedSiteIds): void
    {
        if ($removedSiteIds === []) {
            return;
        }

        $plans = PpmPlan::query()
            ->whereIn('site_id', $removedSiteIds)
            ->whereHas('checklists', fn ($query) => $query->where('ppm_checklists.id', $checklist->id))
            ->count();

        if ($plans > 0) {
            throw ValidationException::withMessages([
                'site_ids' => "PPM plans at a site you're taking off still use this checklist ({$plans}). Take it off those plans first.",
            ]);
        }
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return list<int>
     */
    private static function ids(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    /**
     * Checklist service constructor.
     *
     * @param  \App\Repositories\ChecklistRepository $checklistRepository
     */
    public function __construct(
        private ChecklistRepository $checklistRepository
    ) {
        parent::__construct($checklistRepository);
    }

    /**
     * CC-30: a checklist that a PPM plan still uses can't be deleted. The plan would go on
     * making work orders without its tasks.
     */
    public function delete($model, bool $force_delete = false): void
    {
        $plans = $model->ppmPlans()->where('ppm_plans.status', '!=', PpmPlanStatusEnum::COMPLETED)->count();

        if ($plans > 0) {
            throw ValidationException::withMessages([
                'checklist' => "PPM plans still use this checklist ({$plans}). Take it off those plans first.",
            ]);
        }

        parent::delete($model, $force_delete);
    }

    /**
     * Fill site_id from the onboarding/import site, then from the assigned asset.
     *
     * @param  array<string, mixed>  $data
     */
    public function applySiteId(array &$data, ?int $fallbackSiteId = null): void
    {
        if (! empty($data['site_id'])) {
            $data['site_id'] = (int) $data['site_id'];

            return;
        }

        if ($fallbackSiteId !== null) {
            $data['site_id'] = $fallbackSiteId;

            return;
        }

        if (empty($data['asset_id'])) {
            return;
        }

        $siteId = Asset::query()->where('id', (int) $data['asset_id'])->value('site_id');
        if ($siteId !== null) {
            $data['site_id'] = (int) $siteId;
        }
    }
}
