<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\PermissionEnum;
use App\Support\AssetCategoryHierarchy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * Detail view for one Open PPM (work order) including PPM checklist and tasks.
 */
class OpenPpmDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $ppmPlan = $this->whenLoaded('ppmPlan');
        $checklists = $ppmPlan && $ppmPlan->relationLoaded('checklists')
            ? $ppmPlan->checklists
            : collect();

        if ($this->relationLoaded('asset') && $this->asset && $checklists->isNotEmpty()) {
            $checklists = $checklists->filter(
                fn ($checklist) => AssetCategoryHierarchy::checklistAppliesToAsset($checklist, $this->asset)
            )->values();
        }

        // Progress should be based on actual work_order_maintenance_tasks pivot entries.
        $workOrderTasks = $this->relationLoaded('maintenanceTasks')
            ? $this->maintenanceTasks
            : collect();

        $totalTasks = $workOrderTasks->count();
        // P1-28 (DB-07): "required" as it was when the task was put on this order.
        $requiredTasks = $workOrderTasks->filter(fn ($task) => (bool) $task->onWorkOrder('required'))->count();
        $completedTasks = $workOrderTasks->where('pivot.completed', true)->count();
        $requiredCompletedTasks = $workOrderTasks
            ->filter(fn ($task) => (bool) $task->onWorkOrder('required'))
            ->where('pivot.completed', true)
            ->count();

        return [
            'id' => $this->id,
            'wo_number' => $this->wo_number,
            // The mobile app chooses the PPM or the corrective address by it.
            'work_order_type' => $this->work_order_type,
            'ppm_plan_id' => $this->ppm_plan_id,
            'ppm_due_date' => $this->ppm_due_date?->toDateString(),
            'status' => $this->status,
            'description' => $this->description,
            'target_resolution_at' => $this->target_resolution_at?->toDateTimeString(),
            'assignment_expires_at' => $this->assignment_expires_at?->toDateTimeString(),
            'is_overdue' => $this->isPpmScheduleOverdue(),
            'is_assignment_expired' => $this->isPpmAssignmentExpired(),
            'can_assign' => $this->canAssignPpmTechnician(),
            'schedule_status' => $this->ppmScheduleStatus(),
            'completed_at' => $this->completed_at?->toDateTimeString(),

            'ppm_plan' => PpmPlanResource::make($ppmPlan),

            'checklist_progress' => [
                'total_items' => $totalTasks,
                'required_items' => $requiredTasks,
                'completed_items' => $completedTasks,
                'required_completed' => $requiredCompletedTasks,
            ],

            // Same grouping shape as checklist view (task_groups / ungrouped_tasks / maintenance_tasks),
            // with work-order pivot completion fields on each task.
            'maintenance_tasks' => WorkOrderMaintenanceTaskResource::collection($workOrderTasks),
            'task_groups' => $this->taskGroupsPayload($workOrderTasks),
            'ungrouped_tasks' => WorkOrderMaintenanceTaskResource::collection(
                $workOrderTasks->whereNull('task_group_id')->values()
            ),
            // Backward-compatible flat list (same items as maintenance_tasks).
            'tasks' => WorkOrderMaintenanceTaskResource::collection($workOrderTasks),

            'checklists' => ChecklistResource::collection($checklists),

            'asset' => AssetResource::make($this->whenLoaded('asset')),
            'site' => SiteResource::make($this->whenLoaded('site')),
            // P1-32 (D3): the department (copied from the plan) and its optional category.
            'department_id' => $this->department_id,
            'department' => $this->whenLoaded('department', fn () => $this->department ? [
                'id' => $this->department->id,
                'name' => $this->department->getTranslations('name'),
            ] : null),
            'department_category_id' => $this->department_category_id,
            'assigned_to_user' => UserResource::make($this->whenLoaded('assignedTo')),
            // CC-28: set while the work waits for a new technician because the last one is not available.
            'technician_unavailable' => $this->technicianUnavailableSummary(withName: true),
            // CC-23: the open hold (reason, state, expected end) and whether this user may decide on it.
            'current_hold' => $this->whenLoaded('openPpmHold', fn () => $this->openPpmHold?->summary()),
            'can_decide_hold' => (bool) $request->user()?->can(PermissionEnum::PPM_HOLDS_DECIDE),
            'ppm_due_shift_minutes' => (int) ($this->ppm_due_shift_minutes ?? 0),

            'schedule' => [
                'opened_date' => $this->created_at?->toDateTimeString(),
                'due_by_date' => $this->target_resolution_at?->toDateTimeString(),
                'assignment_expires_at' => $this->assignment_expires_at?->toDateTimeString(),
                'is_overdue' => $this->isPpmScheduleOverdue(),
                'is_assignment_expired' => $this->isPpmAssignmentExpired(),
                'can_assign' => $this->canAssignPpmTechnician(),
                'schedule_status' => $this->ppmScheduleStatus(),
            ],

            'system_logs' => SystemLogResource::collection($this->logsForApiResponse()),
        ];
    }

    /**
     * Mirror ChecklistResource task_groups shape, using work-order pivot tasks.
     *
     * @param  Collection<int, mixed>  $workOrderTasks
     * @return list<array<string, mixed>>
     */
    private function taskGroupsPayload(Collection $workOrderTasks): array
    {
        $grouped = $workOrderTasks
            ->filter(fn ($task) => $task->task_group_id !== null)
            ->groupBy('task_group_id');

        return $grouped->map(function ($tasks) {
            $first = $tasks->first();
            // P1-28 (DB-07): the group as it was when its tasks were put on this order,
            // so a group renamed or removed later still shows here.
            $groupName = $first?->onWorkOrder('group_name');

            if ($groupName === null) {
                return null;
            }

            $group = $first->relationLoaded('taskGroup') ? $first->taskGroup : null;

            return [
                'id' => $first->task_group_id,
                'name' => $groupName,
                'order' => $first->onWorkOrder('group_order'),
                'maintenance_tasks' => WorkOrderMaintenanceTaskResource::collection($tasks->values()),
                'maintenance_tasks_count' => $tasks->count(),
                'created_at' => $group?->created_at?->toDateTimeString(),
                'updated_at' => $group?->updated_at?->toDateTimeString(),
            ];
        })
            ->filter()
            ->sortBy(fn (array $group) => (int) $group['order'])
            ->values()
            ->all();
    }
}
