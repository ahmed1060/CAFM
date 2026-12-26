<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\ServiceTypeEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CorrectiveWorkOrderListResource extends JsonResource
{
    /**
     * Lightweight resource for corrective work order listing (e.g. index).
     * Only includes fields needed for list table; avoids heavy relations.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'wo_number' => $this->wo_number,
            'service_type' => $this->service_type,
            'service_type_label' => ServiceTypeEnum::labels()[$this->service_type] ?? null,
            'description' => $this->description,
            'location' => $this->getLocationDisplay(),
            'location_key' => $this->locationKey(),
            'site_id' => $this->site_id,
            'site_name' => $this->whenLoaded('site', fn () => $this->site ? $this->site->getTranslations('name') : null),
            'department_id' => $this->department_id,
            // P1-31 (D1): the category of the request's department.
            'department_category_id' => $this->department_category_id,
            'department_category' => $this->whenLoaded('departmentCategory', fn () => $this->departmentCategory ? [
                'id' => $this->departmentCategory->id,
                'name' => $this->departmentCategory->getTranslations('name'),
            ] : null),
            'department_name' => $this->whenLoaded('department', fn () => $this->department ? $this->department->getTranslations('name') : null),
            'building_id' => $this->building_id,
            'building_name' => $this->whenLoaded('building', fn () => $this->building ? $this->building->getTranslations('name') : null),
            'floor_id' => $this->floor_id,
            'floor_name' => $this->whenLoaded('floor', fn () => $this->floor ? $this->floor->getTranslations('name') : null),
            'unit_id' => $this->unit_id,
            'unit_name' => $this->whenLoaded('unit', fn () => $this->unit ? $this->unit->getTranslations('name') : null),
            'unit_code' => $this->whenLoaded('unit', fn () => $this->unit?->unit_code),
            'priority' => $this->priority,
            'priority_label' => self::priorityLabel($this->priority),
            'status' => $this->status,
            'status_label' => self::statusLabel($this->status),
            'reported_by' => $this->reported_by,
            'reportedBy' => $this->whenLoaded('reportedBy', fn () => [
                'id' => $this->reportedBy->id,
                'full_name' => $this->reportedBy->full_name,
            ]),
            'assigned_to' => $this->assigned_to,
            // CC-28: set while the work waits for a new technician because the last one is not available.
            'technician_unavailable' => $this->technicianUnavailableSummary(),
            'assignedTo' => $this->whenLoaded('assignedTo', fn () => $this->assignedTo ? [
                'id' => $this->assignedTo->id,
                'full_name' => $this->assignedTo->full_name,
            ] : null),
            'time' => ApiTime::of($this->created_at),
            'created_at' => ApiTime::of($this->created_at),
            'system_logs' => SystemLogResource::collection($this->logsForApiResponse()),
        ];
    }

    protected function getLocationDisplay(): ?string
    {
        if ($this->location) {
            return $this->location;
        }

        if ($this->relationLoaded('building') && $this->relationLoaded('floor')) {
            $parts = [];
            if ($this->building) {
                $parts[] = $this->building->getTranslation('name', 'en') ?? $this->building->getTranslation('name', 'ar');
            }
            if ($this->floor) {
                $name = is_array($this->floor->name) ? ($this->floor->name['en'] ?? $this->floor->name['ar'] ?? null) : $this->floor->name;
                if ($name) {
                    $parts[] = $name;
                }
            }
            if ($this->sub_location) {
                $parts[] = $this->sub_location;
            }

            return $parts ? implode(', ', $parts) : null;
        }

        return $this->sub_location;
    }

    protected static function priorityLabel(?int $priority): ?string
    {
        $labels = [
            WorkOrderPriorityEnum::EMERGENCY => 'Emergency',
            WorkOrderPriorityEnum::HIGH => 'High',
            WorkOrderPriorityEnum::MEDIUM => 'Medium',
            WorkOrderPriorityEnum::LOW => 'Low',
        ];

        return $priority !== null ? ($labels[$priority] ?? null) : null;
    }

    protected static function statusLabel(?int $status): ?string
    {
        $labels = [
            WorkOrderStatusEnum::SUBMITTED => 'Pending Assignment',
            WorkOrderStatusEnum::ASSIGNED => 'Assigned',
            WorkOrderStatusEnum::RESPONDING => 'Responding',
            WorkOrderStatusEnum::IN_PROGRESS => 'In Progress',
            WorkOrderStatusEnum::ON_HOLD => 'On Hold',
            WorkOrderStatusEnum::PENDING_REVIEW => 'Pending Review',
            WorkOrderStatusEnum::REASSIGNED => 'Reassigned',
            WorkOrderStatusEnum::CLOSED => 'Closed',
        ];

        return $status !== null ? ($labels[$status] ?? null) : null;
    }
}
