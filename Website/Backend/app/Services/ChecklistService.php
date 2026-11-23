<?php

namespace App\Services;

use App\Models\Asset;
use App\Repositories\ChecklistRepository;

class ChecklistService extends BaseService
{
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
