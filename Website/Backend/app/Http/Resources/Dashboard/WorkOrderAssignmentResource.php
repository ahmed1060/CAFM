<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkOrderAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'work_order_id' => $this->work_order_id,
            'assigned_to' => $this->assigned_to,
            'assigned_by' => $this->assigned_by,
            'remarks' => $this->remarks,
            'on_hold_comments' => $this->on_hold_comments,
            'assignedToUser' => UserResource::make($this->whenLoaded('assignedToUser')),
            'assignedByUser' => UserResource::make($this->whenLoaded('assignedByUser')),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
