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
            // P1-28 (DB-07): name, description, required, order and group as they were when the
            // task was put on this work order.
            'task_group' => $this->whenLoaded('taskGroup', function () {
                $groupName = $this->onWorkOrder('group_name');
                if (! $this->task_group_id || $groupName === null) {
                    return null;
                }

                return [
                    'id' => $this->task_group_id,
                    'name' => $groupName,
                    'order' => $this->onWorkOrder('group_order'),
                ];
            }),
            'name' => $this->onWorkOrder('name'),
            'description' => $this->onWorkOrder('description'),
            'required' => (bool) $this->onWorkOrder('required'),
            'order' => $this->onWorkOrder('order'),
            // 0 or 1, never true/false: the published mobile apps read a number and can't open the PPM otherwise.
            'completed' => (int) ($this->pivot->completed ?? 0),
            'completed_at' => $completedAt,
            'completed_by' => $this->pivot->completed_by ?? null,
            'completed_by_user' => $this->when($this->pivot && $this->pivot->completed_by, function () {
                // P1-39 (PERF-02c): each user read once per request, not once per task.
                return UserResource::make(app(\App\Support\RequestUserLookup::class)->find((int) $this->pivot->completed_by));
            }),
            'notes' => $this->pivot->notes ?? null,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
