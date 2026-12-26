<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceTaskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'checklist_id' => $this->checklist_id,
            'task_group_id' => $this->task_group_id,
            'task_group' => $this->whenLoaded('taskGroup', function () {
                if (! $this->taskGroup) {
                    return null;
                }

                return [
                    'id' => $this->taskGroup->id,
                    'name' => $this->taskGroup->getTranslations('name'),
                    'order' => $this->taskGroup->order,
                ];
            }),
            'name' => $this->getTranslations('name'),
            'description' => $this->description,
            'required' => $this->required,
            'order' => $this->order,
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
