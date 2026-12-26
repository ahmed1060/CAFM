<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkOrderSparePartsRequestResource extends JsonResource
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
            'part_name' => $this->part_name,
            'quantity' => $this->legacyQuantity(),
            'status' => $this->status,
            'reason' => $this->reason,
            'estimated_delivery' => $this->estimated_delivery,
            'requested_by' => $this->requested_by,
            'requested_at' => ApiTime::of($this->requested_at),
            'requestedByUser' => UserResource::make($this->whenLoaded('requestedByUser')),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
