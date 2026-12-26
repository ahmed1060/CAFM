<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkOrderStatusHistoryResource extends JsonResource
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
            'work_order_id' => $this->work_order_id,
            'status' => $this->status,
            'changed_by' => $this->changed_by,
            'comments' => $this->comments,
            'changedByUser' => UserResource::make($this->whenLoaded('changedByUser')),
            'created_at' => ApiTime::of($this->created_at),
        ];
    }
}
