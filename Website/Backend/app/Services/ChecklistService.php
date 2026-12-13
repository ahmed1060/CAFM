<?php

namespace App\Services;

use App\Models\Asset;
use App\Repositories\ChecklistRepository;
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
