<?php

namespace Tests\Concerns;

use App\Enums\FrequencyEnum;
use App\Models\Asset;
use App\Models\Checklist;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;

/**
 * P1-34 (CLS-08): the PPM generator skips an asset that no checklist of its plan covers.
 * Generator tests give each plan asset a checklist with one task, offered at the plan's site.
 */
trait CoversPlanAssets
{
    protected function coverPlanAssets(PpmPlan $plan): void
    {
        foreach ($plan->assets()->get() as $asset) {
            $this->coverAsset($plan, $asset);
        }
    }

    protected function coverAsset(PpmPlan $plan, Asset $asset): Checklist
    {
        $checklist = Checklist::query()->create([
            'asset_id' => $asset->id,
            'name' => ['en' => 'Checklist '.$asset->serial_number],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);
        $checklist->sites()->syncWithoutDetaching([(int) $plan->site_id]);
        MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'name' => ['en' => 'Inspect '.$asset->serial_number],
            'required' => true,
            'order' => 1,
        ]);
        $plan->checklists()->syncWithoutDetaching([$checklist->id]);

        return $checklist;
    }
}
