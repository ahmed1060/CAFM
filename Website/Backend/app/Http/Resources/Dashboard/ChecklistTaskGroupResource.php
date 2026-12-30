<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChecklistTaskGroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->getTranslations('name'),
            'order' => $this->order,
            'maintenance_tasks' => MaintenanceTaskResource::collection($this->whenLoaded('maintenanceTasks')),
            'maintenance_tasks_count' => $this->when(
                isset($this->maintenance_tasks_count) || $this->relationLoaded('maintenanceTasks'),
                fn () => $this->maintenance_tasks_count
                    ?? $this->maintenanceTasks->count()
            ),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
