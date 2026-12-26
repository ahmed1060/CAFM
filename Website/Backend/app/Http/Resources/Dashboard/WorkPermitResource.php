<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\SafetyCategoryEnum;
use App\Enums\WorkPermitWorkTypeEnum;
use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkPermitResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $categoryLabel = $this->category !== null
            ? (SafetyCategoryEnum::labels()[$this->category] ?? null)
            : null;

        return [
            'id' => $this->id,
            'site_id' => $this->site_id,
            'site_name' => $this->whenLoaded('site', fn () => $this->site ? $this->site->getTranslations('name') : null),
            'asset_category_id' => $this->asset_category_id,
            'checklist_number' => $this->checklist_number,
            'name' => $this->name,
            'description' => $this->description,
            'category_id' => $this->category !== null ? (int) $this->category : null,
            // Return human-readable category label instead of the raw integer value.
            'category' => $categoryLabel ?? $this->category,
            // CLS-07: the permit's own type (Hot Work, Confined Space Entry…); null when never picked.
            'work_type' => $this->work_type,
            'work_type_label' => WorkPermitWorkTypeEnum::labels()[$this->work_type] ?? null,
            'mandatory' => $this->mandatory,
            'last_updated' => ApiTime::of($this->last_updated),
            'created_by_id' => $this->created_by,
            'created_by' => $this->whenLoaded('createdBy', fn () => $this->createdBy?->full_name),
            'site' => SiteResource::make($this->whenLoaded('site')),
            'asset_category' => $this->whenLoaded('assetCategory', function () {
                if (! $this->assetCategory) {
                    return null;
                }

                return [
                    'id' => $this->assetCategory->id,
                    'name' => $this->assetCategory->getTranslations('name'),
                ];
            }),
            'assets' => AssetResource::collection($this->whenLoaded('assets')),
            'assets_count' => $this->whenLoaded('assets', fn () => $this->assets->count()),
            'linked_assets_count' => $this->whenLoaded('assets', fn () => $this->assets->count()),
            'linked_asset_categories' => $this->when(
                $this->relationLoaded('assetCategory') || $this->relationLoaded('assets'),
                function () {
                    if ($this->relationLoaded('assetCategory') && $this->assetCategory) {
                        return [[
                            'id' => $this->assetCategory->id,
                            'name' => $this->assetCategory->getTranslations('name'),
                        ]];
                    }

                    if (! $this->relationLoaded('assets')) {
                        return [];
                    }

                    return $this->assets
                        ->filter(fn ($asset) => $asset->relationLoaded('category') && $asset->category)
                        ->map(fn ($asset) => $asset->category)
                        ->unique('id')
                        ->values()
                        ->map(fn ($category) => [
                            'id' => $category->id,
                            'name' => $category->getTranslations('name'),
                        ])
                        ->values();
                }
            ),
            'linked_ppms_count' => $this->when(
                $this->relationLoaded('linkedPpmPlans'),
                fn () => $this->linkedPpmPlans->count()
            ),
            'linked_ppms' => $this->when(
                $this->relationLoaded('linkedPpmPlans'),
                fn () => $this->linkedPpmPlans->map(fn ($plan) => [
                    'id' => $plan->id,
                    'plan_number' => $plan->plan_number,
                    'name' => $plan->getTranslations('name'),
                ])->values()
            ),
            'tasks' => WorkPermitTaskResource::collection($this->whenLoaded('tasks')),
            'tasks_count' => $this->whenLoaded('tasks', fn () => $this->tasks->count()),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
