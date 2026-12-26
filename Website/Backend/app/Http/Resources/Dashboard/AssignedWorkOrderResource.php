<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\WorkOrderTypeEnum;
use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignedWorkOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'wo_number' => $this->wo_number,
            'work_order_type' => $this->work_order_type,
            'status' => $this->status,
            'priority' => $this->priority,
            'description' => $this->description,
            'ppm_plan_id' => $this->ppm_plan_id,
            'ppm_due_date' => $this->ppm_due_date?->toDateString(),
            'ppm_name' => $this->whenLoaded('ppmPlan', fn () => $this->ppmPlan?->getTranslations('name')),
            // V7 S4: the phone asks for the counter when a running-hours PPM is finished.
            'ppm_plan' => $this->whenLoaded('ppmPlan', fn () => $this->ppmPlan ? [
                'id' => $this->ppmPlan->id,
                'hours_interval' => $this->ppmPlan->hours_interval,
            ] : null),
            'is_overdue' => (int) $this->work_order_type === WorkOrderTypeEnum::PPM && $this->ppm_plan_id
                ? $this->isPpmScheduleOverdue()
                : null,
            'is_assignment_expired' => (int) $this->work_order_type === WorkOrderTypeEnum::PPM && $this->ppm_plan_id
                ? $this->isPpmAssignmentExpired()
                : null,
            'can_assign' => (int) $this->work_order_type === WorkOrderTypeEnum::PPM && $this->ppm_plan_id
                ? $this->canAssignPpmTechnician()
                : null,
            'schedule_status' => (int) $this->work_order_type === WorkOrderTypeEnum::PPM && $this->ppm_plan_id
                ? $this->ppmScheduleStatus()
                : null,
            'assignment_expires_at' => ApiTime::of($this->assignment_expires_at),
            'site_id' => $this->site_id,
            'building_id' => $this->building_id,
            'floor_id' => $this->floor_id,
            'unit_id' => $this->unit_id,
            'asset_id' => $this->asset_id,
            'assigned_to' => $this->assigned_to,
            'site' => SiteResource::make($this->whenLoaded('site')),
            'building' => BuildingResource::make($this->whenLoaded('building')),
            'asset' => AssetResource::make($this->whenLoaded('asset')),
            'assigned_to_user' => UserResource::make($this->whenLoaded('assignedTo')),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
            'system_logs' => SystemLogResource::collection($this->logsForApiResponse()),
        ];
    }
}
