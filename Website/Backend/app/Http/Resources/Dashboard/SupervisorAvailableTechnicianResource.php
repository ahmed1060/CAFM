<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupervisorAvailableTechnicianResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'specialty' => $this->department
                ? $this->department->getTranslations('name')
                : [
                    'en' => 'Technician',
                    'ar' => 'فني',
                ],
            // P1-42 (WO-10): every department of the technician; `specialty` stays for older apps.
            'departments' => DepartmentSummaryResource::collection($this->resource->allDepartments())->resolve(),
            'active_tasks_count' => (int) ($this->active_tasks_count ?? 0),
            'availability_status' => 'available',
        ];
    }
}
