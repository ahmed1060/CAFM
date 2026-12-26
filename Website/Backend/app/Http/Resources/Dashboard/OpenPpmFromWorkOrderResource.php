<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\PermissionEnum;
use App\Enums\ServiceClassEnum;
use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * List view for Open PPM (work order with ppm_plan_id).
 */
class OpenPpmFromWorkOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // A plan with no service takes its department's (PpmPlan::scopeOfServiceClass).
        $serviceClass = $this->relationLoaded('ppmPlan')
            ? ($this->ppmPlan?->service_class ?? ($this->relationLoaded('department') ? $this->department?->service_class : null))
            : null;

        return [
            'id' => $this->id,
            'wo_number' => $this->wo_number,
            'ppm_number' => $this->wo_number,
            'ppm_plan_id' => $this->ppm_plan_id,
            'ppm_due_date' => $this->ppm_due_date?->toDateString(),
            'ppm_name' => $this->whenLoaded('ppmPlan', fn () => $this->ppmPlan?->getTranslations('name')),
            'service_class' => $serviceClass,
            'service_class_label' => $serviceClass !== null ? (ServiceClassEnum::labels()[(int) $serviceClass] ?? null) : null,
            'frequency' => $this->relationLoaded('ppmPlan') ? $this->ppmPlan?->frequency : null,
            'opened_date' => ApiTime::of($this->created_at),
            'due_by_date' => ApiTime::of($this->target_resolution_at),
            'assignment_expires_at' => ApiTime::of($this->assignment_expires_at),
            'is_overdue' => $this->isPpmScheduleOverdue(),
            'is_assignment_expired' => $this->isPpmAssignmentExpired(),
            'can_assign' => $this->canAssignPpmTechnician(),
            'schedule_status' => $this->ppmScheduleStatus(),
            'status' => $this->status,
            'site_id' => $this->site_id,
            'site' => SiteResource::make($this->whenLoaded('site')),
            // P1-32 (D3): the department (copied from the plan) and its optional category.
            'department_id' => $this->department_id,
            'department' => $this->whenLoaded('department', fn () => $this->department ? [
                'id' => $this->department->id,
                'name' => $this->department->getTranslations('name'),
            ] : null),
            'department_category_id' => $this->department_category_id,
            'assigned_to' => $this->assigned_to,
            // CC-28: set while the work waits for a new technician because the last one is not available.
            'technician_unavailable' => $this->technicianUnavailableSummary(),
            'assigned_to_user' => UserResource::make($this->whenLoaded('assignedTo')),
            // CC-23: the open hold (reason, state, expected end) and whether this user may decide on it.
            'current_hold' => $this->whenLoaded('openPpmHold', fn () => $this->openPpmHold?->summary()),
            'can_decide_hold' => (bool) $request->user()?->can(PermissionEnum::PPM_HOLDS_DECIDE),
            'ppm_due_shift_minutes' => (int) ($this->ppm_due_shift_minutes ?? 0),
            'asset_id' => $this->asset_id,
            'asset' => AssetResource::make($this->whenLoaded('asset')),
            'description' => $this->description,
            'system_logs' => SystemLogResource::collection($this->logsForApiResponse()),
        ];
    }
}
