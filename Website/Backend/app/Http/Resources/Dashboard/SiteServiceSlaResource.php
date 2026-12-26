<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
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
            // P1-31 (D1): the SLA is per department; service_type is history for app versions already installed.
            'department_id' => $this->department_id,
            'department' => $this->whenLoaded('department', fn () => $this->department ? [
                'id' => $this->department->id,
                'name' => $this->department->getTranslations('name'),
                'code' => $this->department->code,
            ] : null),
            'service_type' => $this->service_type,
            'priority' => $this->priority,
            'response_time_during_minutes' => $this->response_time_during_minutes,
            'resolution_time_during_minutes' => $this->resolution_time_during_minutes,
            'response_time_after_minutes' => $this->response_time_after_minutes,
            'resolution_time_after_minutes' => $this->resolution_time_after_minutes,
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
