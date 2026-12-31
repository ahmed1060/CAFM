<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\ServiceClassEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $category = $this->whenLoaded('category');
        $categoryHierarchy = $this->buildCategoryHierarchy($category);

        return [
            'id' => $this->id,
            'serial_number' => $this->serial_number,
            'name' => $this->getTranslations('name'),
            'category_id' => $this->category_id,
            'service_class' => $this->service_class,
            'service_class_label' => $this->service_class !== null
                ? (ServiceClassEnum::labels()[(int) $this->service_class] ?? null)
                : null,
            'manufacturer' => $this->manufacturer,
            'model' => $this->model,
            'site_id' => $this->site_id,
            'location_details' => $this->location_details,
            'qr_code_url' => $this->qr_code_url,
            'installation_date' => $this->installation_date?->toDateString(),
            'warranty_expiry' => $this->warranty_expiry?->toDateString(),
            'last_maintenance_date' => $this->last_maintenance_date?->toDateString(),
            'next_maintenance_date' => $this->next_maintenance_date?->toDateString(),
            'specifications' => $this->specifications,
            'notes' => $this->notes,
            'status' => $this->status,
            'site' => $this->whenLoaded('site', fn () => $this->site ? SiteResource::make($this->site) : null),
            'category_hierarchy' => $categoryHierarchy,
            'media' => AssetMediaResource::collection($this->whenLoaded('media')),
            // Backward-compatible alias to match corrective requests photo shape.
            'photos' => $this->whenLoaded('media', fn () => $this->media->map(fn ($m) => [
                'id' => $m->id,
                'file_url' => \App\Services\MediaService::fileUrl($m->file_url),
                'uploaded_by' => $m->uploaded_by,
            ])),
            'ppm_plans' => PpmPlanResource::collection($this->whenLoaded('ppmPlans')),
            'maintenance_log' => AssetMaintenanceLogWorkOrderResource::collection(
                $this->whenLoaded('maintenanceLogWorkOrders')
            ),
            'work_permits' => WorkPermitResource::collection($this->whenLoaded('workPermits')),
            'asset_health' => $this->when(
                isset($this->total_maintenance_events) || isset($this->avg_response_time) || isset($this->days_since_last_issue),
                fn () => [
                    'total_maintenance_events' => (int) ($this->total_maintenance_events ?? 0),
                    'avg_response_time' => (string) ($this->avg_response_time ?? '0h'),
                    'days_since_last_issue' => $this->days_since_last_issue !== null ? (int) $this->days_since_last_issue : null,
                ]
            ),
            'recent_maintenance_history' => $this->whenLoaded('recentMaintenanceWorkOrders', function () {
                return $this->recentMaintenanceWorkOrders->map(fn ($wo) => [
                    'id' => $wo->id,
                    'title' => $wo->work_order_type === WorkOrderTypeEnum::PPM && $wo->ppmPlan
                        ? ($wo->ppmPlan->name ?? $wo->description)
                        : $wo->description,
                    'date' => ApiTime::written($wo->completed_at),
                    'assigned_to' => $wo->relationLoaded('assignment') && $wo->assignment?->relationLoaded('assignedToUser') && $wo->assignment->assignedToUser
                        ? $wo->assignment->assignedToUser->name
                        : ($wo->relationLoaded('assignedTo') && $wo->assignedTo ? $wo->assignedTo->name : null),
                    'work_order_type' => $wo->work_order_type,
                    'work_order_type_label' => $wo->work_order_type === WorkOrderTypeEnum::PPM ? 'PPM' : 'Corrective',
                    'status' => 'completed',
                ]);
            }),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }

    /**
     * Build category hierarchy: Category -> Sub Category -> Type
     *
     * @param  mixed  $category
     * @return array<string, mixed>
     */
    private function buildCategoryHierarchy($category): array
    {
        if (! $category) {
            return [
                'category' => null,
                'sub_category' => null,
                'type' => null,
            ];
        }

        $type = null;
        $subCategory = null;
        $mainCategory = null;

        // Determine the level of the current category
        $currentLevel = $category->level ?? null;

        if ($currentLevel === 3) {
            // Type level - get parent (Sub Category) and parent's parent (Category)
            $type = [
                'id' => $category->id,
                'name' => $category->getTranslations('name'),
            ];

            // Get parent (Sub Category)
            $parent = $category->parent ?? null;
            if ($parent) {
                $subCategory = [
                    'id' => $parent->id,
                    'name' => $parent->getTranslations('name'),
                ];

                // Get parent's parent (Category)
                $grandParent = $parent->parent ?? null;
                if ($grandParent) {
                    $mainCategory = [
                        'id' => $grandParent->id,
                        'name' => $grandParent->getTranslations('name'),
                    ];
                }
            }
        } elseif ($currentLevel === 2) {
            // Sub Category level - get parent (Category)
            $subCategory = [
                'id' => $category->id,
                'name' => $category->getTranslations('name'),
            ];

            // Get parent (Category)
            $parent = $category->parent ?? null;
            if ($parent) {
                $mainCategory = [
                    'id' => $parent->id,
                    'name' => $parent->getTranslations('name'),
                ];
            }
        } elseif ($currentLevel === 1) {
            // Category level
            $mainCategory = [
                'id' => $category->id,
                'name' => $category->getTranslations('name'),
            ];
        }

        return [
            'category' => $mainCategory,
            'sub_category' => $subCategory,
            'type' => $type,
        ];
    }
}
