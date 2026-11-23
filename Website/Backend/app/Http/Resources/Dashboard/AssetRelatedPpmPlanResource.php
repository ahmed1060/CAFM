<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\PpmPlanStatusEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * PPM plans linked to an asset via asset_ppm_plan (Related PPM Plans widget).
 */
class AssetRelatedPpmPlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $labels = PpmPlanStatusEnum::labels();

        return [
            'id' => $this->id,
            'plan_number' => $this->plan_number,
            'name' => $this->getTranslations('name'),
            'due_date' => $this->next_due?->toDateString(),
            'status' => $this->status,
            'status_label' => $labels[(int) $this->status] ?? null,
        ];
    }
}
