<?php

namespace App\Http\Resources\Dashboard;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkOrderMaintenanceTaskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Handle pivot completed_at (can be string or Carbon instance)
        $completedAt = null;
        if ($this->pivot && $this->pivot->completed_at) {
            $completedAt = is_string($this->pivot->completed_at)
                ? Carbon::parse($this->pivot->completed_at)->toDateTimeString()
                : $this->pivot->completed_at->toDateTimeString();
        }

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
            'completed' => $this->pivot->completed ?? false,
            'completed_at' => $completedAt,
            'completed_by' => $this->pivot->completed_by ?? null,
            'completed_by_user' => $this->when($this->pivot && $this->pivot->completed_by, function () {
                return UserResource::make(\App\Models\User::find($this->pivot->completed_by));
            }),
            'notes' => $this->pivot->notes ?? null,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
