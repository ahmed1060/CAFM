<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\SystemLogAction;
use App\Enums\WorkOrderStatusEnum;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CorrectiveWorkOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $timeTracking = $this->timeTracking();
        $slaPerformance = $this->slaPerformance();

        return [
            'id' => $this->id,
            'work_order_type' => $this->work_order_type,
            'wo_number' => $this->wo_number,
            'service_type' => $this->service_type,
            'maintenance_category' => $this->maintenance_category,
            'priority' => $this->priority,
            'status' => $this->status,
            'description' => $this->description,
            'sub_location' => $this->sub_location,
            'location' => $this->location,
            'site_id' => $this->site_id,
            'department_id' => $this->department_id,
            // P1-31 (D1): the category of the request's department.
            'department_category_id' => $this->department_category_id,
            'department_category' => $this->whenLoaded('departmentCategory', fn () => $this->departmentCategory ? [
                'id' => $this->departmentCategory->id,
                'name' => $this->departmentCategory->getTranslations('name'),
            ] : null),
            'building_id' => $this->building_id,
            'floor_id' => $this->floor_id,
            'unit_id' => $this->unit_id,
            'site' => SiteResource::make($this->whenLoaded('site')),
            'department' => DepartmentResource::make($this->whenLoaded('department')),
            'building' => BuildingResource::make($this->whenLoaded('building')),
            'floor' => $this->whenLoaded('floor', fn () => $this->floor ? ['id' => $this->floor->id, 'name' => $this->floor->name] : null),
            'unit' => $this->whenLoaded('unit', fn () => $this->unit ? UnitResource::make($this->unit) : null),
            'created_by' => $this->created_by,
            'reported_by' => $this->reported_by,
            'assigned_to' => $this->assigned_to,
            // CC-28: set while the work waits for a new technician because the last one is not available.
            'technician_unavailable' => $this->technicianUnavailableSummary(withName: true),
            'createdBy' => UserResource::make($this->whenLoaded('createdBy')),
            'reportedBy' => UserResource::make($this->whenLoaded('reportedBy')),
            'assignedTo' => UserResource::make($this->whenLoaded('assignedTo')),
            'asset_id' => $this->asset_id,
            // V7 / CAFM Industrial (S2): how the machine got onto the request (1 scanned, 2 picked)
            'machine_source' => $this->machine_source !== null ? (int) $this->machine_source : null,
            'machine_note' => $this->machine_note,
            // Owner decision #11 (Dec 22): AssetDomainEnum; null on requests made before it.
            'request_domain' => $this->request_domain !== null ? (int) $this->request_domain : null,
            'asset' => AssetResource::make($this->whenLoaded('asset')),
            'external_request_id' => $this->external_request_id,
            'external_source' => $this->external_source,
            'target_response_at' => $this->target_response_at?->toDateTimeString(),
            'target_resolution_at' => $this->target_resolution_at?->toDateTimeString(),
            'responded_at' => $this->responded_at?->toDateTimeString(),
            'started_at' => $this->started_at?->toDateTimeString(),
            'completed_at' => $this->completed_at?->toDateTimeString(),
            // Track the latest completion/reassignment events from history (important when completed_at gets cleared on reassign).
            'last_completed_at' => $this->lastCompletedAt()?->toDateTimeString(),
            'last_reassigned_at' => $this->lastReassignedAt()?->toDateTimeString(),
            'closed_at' => $this->closed_at?->toDateTimeString(),
            'on_hold_reason' => $this->on_hold_reason,
            'on_hold_started_at' => $this->on_hold_started_at?->toDateTimeString(),
            'sla_frozen_minutes' => $this->sla_frozen_minutes,
            'active_sla_minutes' => $timeTracking['active_sla_minutes'],
            'time_tracking' => $timeTracking,
            'sla_performance' => $slaPerformance,
            'sparePartsRequests' => WorkOrderSparePartsRequestResource::collection($this->whenLoaded('sparePartsRequests')),
            'assignment' => WorkOrderAssignmentResource::make($this->whenLoaded('assignment')),
            'status_history' => WorkOrderStatusHistoryResource::collection($this->whenLoaded('statusHistory')),
            'system_logs' => SystemLogResource::collection($this->filteredSystemLogs()),
            'media' => $this->whenLoaded('media', fn () => $this->media->map(fn ($m) => [
                'id' => $m->id,
                'file_url' => MediaService::fileUrl($m->file_url),
            ])),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }

    /**
     * Hide "completion notes" metadata when the work order is no longer in review/closed.
     * This prevents old pending_review notes from showing after a supervisor reassigns the same technician.
     */
    private function filteredSystemLogs()
    {
        $logs = $this->auditTrailLogsForApiResponse();
        $status = (int) $this->status;

        if ($status === WorkOrderStatusEnum::PENDING_REVIEW || $status === WorkOrderStatusEnum::CLOSED) {
            return $logs;
        }

        return $logs->map(function ($log) {
            if ($log->action !== SystemLogAction::WORK_ORDER_PENDING_REVIEW) {
                return $log;
            }

            $meta = is_array($log->metadata) ? $log->metadata : [];
            unset($meta['notes']);
            $log->metadata = $meta;

            return $log;
        });
    }
}
