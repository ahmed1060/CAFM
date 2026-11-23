<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiteServiceSlaResource extends JsonResource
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
            'site_id' => $this->site_id,
            'service_type' => $this->service_type,
            'priority' => $this->priority,
            'response_time_during_minutes' => $this->response_time_during_minutes,
            'resolution_time_during_minutes' => $this->resolution_time_during_minutes,
            'response_time_after_minutes' => $this->response_time_after_minutes,
            'resolution_time_after_minutes' => $this->resolution_time_after_minutes,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
