<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChecklistResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $categoryHierarchyIds = $this->resolveCategoryHierarchyIds();
        $frequencies = $this->relationLoaded('ppmPlans') ? $this->planFrequencies() : [];

        return [
            'id' => $this->id,
            'ppm_plan_id' => $this->ppm_plan_id,
            'category_id' => $categoryHierarchyIds['category_id'],
            'sub_category_id' => $categoryHierarchyIds['sub_category_id'],
            'asset_type_id' => $categoryHierarchyIds['asset_type_id'],
            'asset_id' => $this->asset_id,
            // P1-33: the sites the checklist is offered at (site_id is the first of them).
            'site_id' => $this->site_id,
            'site_ids' => $this->whenLoaded('sites', fn () => $this->sites->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()),
            'sites' => $this->whenLoaded('sites', fn () => $this->sites->map(fn ($site) => [
                'id' => $site->id,
                'name' => $site->getTranslations('name'),
            ])->values()),
            'name' => $this->getTranslations('name'),
            // CLS-06: read from the PPM plans that use the checklist, never set on it. 'frequency' stays
            // for older clients: the plans' frequency when they all share one, otherwise null.
            'frequencies' => $this->whenLoaded('ppmPlans', fn () => $frequencies),
            'frequency' => count($frequencies) === 1 ? $frequencies[0] : null,
            // What the lists show: a machine plan may run by running hours or every N months instead.
            'schedules' => $this->whenLoaded('ppmPlans', fn () => $this->planSchedules()),
            'duration' => $this->duration,
            'safety_notes' => $this->safety_notes,
            'description' => $this->description,
            'required_tools' => $this->required_tools ?? [],
            'category' => AssetCategoryResource::make($this->whenLoaded('category')),
            'asset' => $this->whenLoaded('asset', function () {
                return [
                    'id' => $this->asset->id,
                    'serial_number' => $this->asset->serial_number,
                    'name' => $this->asset->getTranslations('name'),
                ];
            }),
            // Asset type (from level 3 asset category linked to this checklist)
            'asset_type' => $this->whenLoaded('category', function () {
                if ($this->category && $this->category->level === 3) {
                    return [
                        'name' => $this->category->getTranslations('name'),
                    ];
                }

                return null;
            }),
            'maintenance_tasks' => MaintenanceTaskResource::collection($this->whenLoaded('maintenanceTasks')),
            'task_groups' => $this->when(
                $this->relationLoaded('maintenanceTasks'),
                function () {
                    $grouped = $this->maintenanceTasks
                        ->filter(fn ($task) => $task->task_group_id !== null)
                        ->groupBy('task_group_id');

                    $groups = $grouped->map(function ($tasks) {
                        $group = $tasks->first()?->relationLoaded('taskGroup')
                            ? $tasks->first()->taskGroup
                            : null;

                        if (! $group) {
                            return null;
                        }

                        $group->setRelation('maintenanceTasks', $tasks->values());

                        return $group;
                    })
                        ->filter()
                        ->sortBy(fn ($group) => (int) $group->order)
                        ->values();

                    return ChecklistTaskGroupResource::collection($groups);
                }
            ),
            'ungrouped_tasks' => $this->when(
                $this->relationLoaded('maintenanceTasks'),
                function () {
                    return MaintenanceTaskResource::collection(
                        $this->maintenanceTasks->whereNull('task_group_id')->values()
                    );
                }
            ),
            'maintenance_tasks_count' => $this->maintenance_tasks_count
                ?? ($this->relationLoaded('maintenanceTasks') ? $this->maintenanceTasks->count() : null),
            'tasks_count' => $this->maintenance_tasks_count
                ?? ($this->relationLoaded('maintenanceTasks') ? $this->maintenanceTasks->count() : null),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }

    /**
     * Split stored category (leaf) into hierarchy IDs for form dropdowns.
     *
     * @return array{category_id: ?int, sub_category_id: ?int, asset_type_id: ?int}
     */
    private function resolveCategoryHierarchyIds(): array
    {
        $category = $this->relationLoaded('category') ? $this->category : null;

        if (! $category) {
            return [
                'category_id' => $this->category_id,
                'sub_category_id' => null,
                'asset_type_id' => null,
            ];
        }

        $level = $category->level ?? null;

        if ($level === 3) {
            $subCategory = $category->parent;
            $mainCategory = $subCategory?->parent;

            return [
                'category_id' => $mainCategory?->id,
                'sub_category_id' => $subCategory?->id,
                'asset_type_id' => $category->id,
            ];
        }

        if ($level === 2) {
            return [
                'category_id' => $category->parent?->id,
                'sub_category_id' => $category->id,
                'asset_type_id' => null,
            ];
        }

        return [
            'category_id' => $category->id,
            'sub_category_id' => null,
            'asset_type_id' => null,
        ];
    }
}
