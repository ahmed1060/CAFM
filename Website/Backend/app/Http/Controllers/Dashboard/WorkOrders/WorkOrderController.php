<?php

namespace App\Http\Controllers\Dashboard\WorkOrders;

use App\Enums\PermissionEnum;
use App\Enums\SystemLogAction;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\WorkOrders\AssignPpmWorkOrderRequest;
use App\Http\Requests\Dashboard\WorkOrders\CompleteWorkOrderTasksRequest;
use App\Http\Requests\Dashboard\WorkOrders\UpdateWorkOrderTaskRequest;
use App\Http\Resources\Dashboard\AssignedWorkOrderResource;
use App\Http\Resources\Dashboard\OpenPpmFromWorkOrderResource;
use App\Http\Resources\Dashboard\WorkOrderMaintenanceTaskResource;
use App\Models\WorkOrder;
use App\Services\SystemLogService;
use App\Services\WorkOrderService;
use App\Support\WorkOrderExecution;
use App\Support\WorkOrderTaskEdits;
use App\Traits\HandlesSiteScoping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * WorkOrderController for PPM work orders maintenance tasks management.
 * Corrective work orders are handled by CorrectiveWorkOrderController.
 */
class WorkOrderController extends Controller
{
    use HandlesSiteScoping;

    public function __construct(
        private WorkOrderService $workOrderService,
        private SystemLogService $systemLogService,
    ) {
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_VIEW)->only(['myAssigned', 'myAssignedStats', 'myAssignedPerformance']);
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_EXECUTE)->only(['getTasks', 'completeTasks', 'updateTask', 'uncompleteTask']);
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_ASSIGN)->only(['assign']);
    }

    /**
     * List work orders assigned to authenticated user (token-based).
     * Optional query param: status
     */
    public function myAssigned(Request $request)
    {
        $userId = $request->user()->id;
        $status = $request->input('status');
        $workOrderType = $request->input('work_order_type');

        $workOrders = $this->workOrderService->list(
            withRelations: ['site', 'building', 'asset', 'assignedTo', 'ppmPlan', 'systemLogs.actor.roles'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->mergeWithSiteScopeCallback(function ($query) use ($userId, $status, $workOrderType) {
                $query->where('assigned_to', $userId);

                if ($status !== null && $status !== '') {
                    $query->where('status', (int) $status);
                }

                if ($workOrderType !== null && $workOrderType !== '' && in_array((int) $workOrderType, WorkOrderTypeEnum::all(), true)) {
                    $query->where('work_order_type', (int) $workOrderType);
                }
            })
        );

        return AssignedWorkOrderResource::collection($workOrders);
    }

    /**
     * Get stats for work orders assigned to authenticated user (token-based).
     *
     * Cards:
     * - today_count: assigned work orders created today
     * - pending_count: status in [IN_PROGRESS, PENDING_REVIEW, REASSIGNED]
     * - done_count: status = CLOSED
     * - recent_orders: last 5 assigned work orders (same shape as AssignedWorkOrderResource)
     *
     * Optional query params:
     * - work_order_type (1=PPM, 2=CORRECTIVE) — applies to counts and recent list
     * - status — optional filter for recent_orders only
     */
    public function myAssignedStats(Request $request)
    {
        $userId = $request->user()->id;
        $workOrderType = $request->input('work_order_type');
        $status = $request->input('status');

        $baseQuery = WorkOrder::query()->where('assigned_to', $userId);

        $siteScope = $this->getSiteScopeCallback();
        $siteScope($baseQuery);

        if ($workOrderType !== null && $workOrderType !== '' && in_array((int) $workOrderType, WorkOrderTypeEnum::all(), true)) {
            $baseQuery->where('work_order_type', (int) $workOrderType);
        }

        $todayCount = (clone $baseQuery)
            ->whereDate('created_at', now()->toDateString())
            ->count();

        $pendingCount = (clone $baseQuery)
            ->whereIn('status', [
                WorkOrderStatusEnum::IN_PROGRESS,
                WorkOrderStatusEnum::PENDING_REVIEW,
                WorkOrderStatusEnum::REASSIGNED,
            ])
            ->count();

        $doneCount = (clone $baseQuery)
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->count();

        $recentQuery = WorkOrder::query()
            ->with(['site', 'building', 'asset', 'assignedTo', 'ppmPlan', 'systemLogs.actor.roles'])
            ->where('assigned_to', $userId)
            ->where('status', '<>', WorkOrderStatusEnum::CLOSED)
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at');

        $siteScope($recentQuery);

        if ($status !== null && $status !== '') {
            $recentQuery->where('status', (int) $status);
        }

        if ($workOrderType !== null && $workOrderType !== '' && in_array((int) $workOrderType, WorkOrderTypeEnum::all(), true)) {
            $recentQuery->where('work_order_type', (int) $workOrderType);
        }

        $recentOrders = $recentQuery->limit(5)->get();

        return $this->responseWithData([
            'today_count' => $todayCount,
            'pending_count' => $pendingCount,
            'done_count' => $doneCount,
            'recent_orders' => AssignedWorkOrderResource::collection($recentOrders)->resolve(),
            // The app shows the incident report card only to who may send one.
            'can_report_incidents' => $request->user()->can(PermissionEnum::INCIDENTS_CREATE),
        ]);
    }

    /**
     * Performance stats for authenticated assignee (mobile dashboard).
     *
     * Returns:
     * - this_month: total_tasks, completed, avg_time_hours
     * - tasks_by_type: ppm, corrective
     * - recent_completions: latest completed/closed work orders
     *
     * Optional query param:
     * - work_order_type (1=PPM, 2=CORRECTIVE)
     */
    public function myAssignedPerformance(Request $request)
    {
        $userId = $request->user()->id;
        $workOrderType = $request->input('work_order_type');

        $baseQuery = WorkOrder::query()->where('assigned_to', $userId);
        $siteScope = $this->getSiteScopeCallback();
        $siteScope($baseQuery);

        if ($workOrderType !== null && $workOrderType !== '' && in_array((int) $workOrderType, WorkOrderTypeEnum::all(), true)) {
            $baseQuery->where('work_order_type', (int) $workOrderType);
        }

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $thisMonthBase = (clone $baseQuery)
            ->whereBetween('created_at', [$monthStart . ' 00:00:00', $monthEnd . ' 23:59:59']);

        $totalTasks = (clone $thisMonthBase)->count();
        $completedCount = (clone $thisMonthBase)
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->count();

        $avgMinutes = (clone $thisMonthBase)
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->where(function ($q) {
                $q->whereNotNull('completed_at')->orWhereNotNull('closed_at');
            })
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, COALESCE(started_at, responded_at, created_at), COALESCE(closed_at, completed_at))) as avg_minutes')
            ->value('avg_minutes');

        $avgHours = $avgMinutes !== null ? round(((float) $avgMinutes) / 60, 1) : 0.0;

        $ppmCount = (clone $thisMonthBase)
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->count();
        $correctiveCount = (clone $thisMonthBase)
            ->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE)
            ->count();

        $recentCompletions = (clone $baseQuery)
            ->with(['asset'])
            ->where('status', WorkOrderStatusEnum::CLOSED)
            ->where(function ($q) {
                $q->whereNotNull('completed_at')->orWhereNotNull('closed_at');
            })
            ->orderByDesc('closed_at')
            ->orderByDesc('completed_at')
            ->limit(10)
            ->get()
            ->map(function (WorkOrder $workOrder) {
                return [
                    'id' => $workOrder->id,
                    'wo_number' => $workOrder->wo_number,
                    'asset_name' => $workOrder->asset?->getTranslation('name', 'en', false)
                        ?? $workOrder->asset?->getTranslation('name', 'ar', false),
                    'completed_date' => $workOrder->closed_at?->toDateString()
                        ?? $workOrder->completed_at?->toDateString(),
                ];
            })
            ->values();

        return $this->responseWithData([
            'this_month' => [
                'total_tasks' => $totalTasks,
                'completed' => $completedCount,
                'avg_time_hours' => $avgHours,
            ],
            'tasks_by_type' => [
                'ppm' => $ppmCount,
                'corrective' => $correctiveCount,
            ],
            'recent_completions' => $recentCompletions,
        ]);
    }

    /**
     * Get maintenance tasks for a work order (with completion status).
     */
    public function getTasks(string $id)
    {
        $workOrder = $this->workOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);

        // Load tasks with pivot data
        $tasks = $workOrder->maintenanceTasks()
            ->with(['checklist', 'taskGroup'])
            ->get();

        return WorkOrderMaintenanceTaskResource::collection($tasks);
    }

    /**
     * Complete/uncomplete multiple tasks for a work order.
     */
    public function completeTasks(CompleteWorkOrderTasksRequest $request, string $id)
    {
        $workOrder = $this->workOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        $userId = $request->user()->id;
        $tasksData = $request->validated()['tasks'];

        WorkOrderTaskEdits::assertEditable($workOrder);
        WorkOrderTaskEdits::assertAttached($workOrder, array_column($tasksData, 'maintenance_task_id'));

        $syncData = [];
        foreach ($tasksData as $taskData) {
            $syncData[$taskData['maintenance_task_id']] = [
                'completed' => $taskData['completed'],
                'completed_at' => $taskData['completed'] ? now() : null,
                'completed_by' => $taskData['completed'] ? $userId : null,
                'notes' => $taskData['notes'] ?? null,
            ];
        }

        // P1-33 (INT-14): only the tasks already on the order are updated; none are added.
        foreach ($syncData as $taskId => $pivotData) {
            $workOrder->maintenanceTasks()->updateExistingPivot($taskId, $pivotData);
        }

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_TASKS_UPDATED,
            $workOrder->fresh(),
            null,
            null,
            [
                'task_count' => count($syncData),
                'maintenance_task_ids' => array_keys($syncData),
            ]
        );

        // Reload tasks with relationships
        $tasks = $workOrder->maintenanceTasks()
            ->with(['checklist', 'taskGroup'])
            ->get();

        return $this->responseResource(
            WorkOrderMaintenanceTaskResource::collection($tasks),
            ['message' => 'Tasks updated successfully']
        );
    }

    /**
     * Update a single task completion status.
     */
    public function updateTask(UpdateWorkOrderTaskRequest $request, string $id, string $taskId)
    {
        $workOrder = $this->workOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        // P1-28 (DB-07) and P1-33 (INT-14): only a task already on the order can be ticked or
        // unticked; tasks are never added here, and closed or in-review orders don't change.
        if (! $workOrder->maintenanceTasks()->whereKey((int) $taskId)->exists()) {
            return $this->showMessage('Maintenance task not found on this work order', 404);
        }

        WorkOrderTaskEdits::assertEditable($workOrder);

        $data = $request->validated();
        $userId = $request->user()->id;

        $pivotData = [
            'completed' => true,
            'completed_at' => now(),
            'completed_by' => $userId,
        ];
        // FRM-13: ticking a task keeps the notes already saved on it unless new notes are sent.
        if (array_key_exists('notes', $data)) {
            $pivotData['notes'] = $data['notes'];
        }

        $workOrder->maintenanceTasks()->updateExistingPivot((int) $taskId, $pivotData);

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_TASK_COMPLETED,
            $workOrder->fresh(),
            null,
            null,
            ['maintenance_task_id' => (int) $taskId]
        );

        // Reload the task with relationships
        $updatedTask = $workOrder->maintenanceTasks()
            ->where('maintenance_tasks.id', $taskId)
            ->with(['checklist', 'taskGroup'])
            ->first();

        return $this->responseResource(
            WorkOrderMaintenanceTaskResource::make($updatedTask),
            ['message' => 'Task updated successfully']
        );
    }

    /**
     * Uncomplete a task (remove completion).
     */
    public function uncompleteTask(string $id, string $taskId)
    {
        $workOrder = $this->workOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        // P1-28 (DB-07) and P1-33 (INT-14): only a task already on the order can be ticked or
        // unticked; tasks are never added here, and closed or in-review orders don't change.
        if (! $workOrder->maintenanceTasks()->whereKey((int) $taskId)->exists()) {
            return $this->showMessage('Maintenance task not found on this work order', 404);
        }

        WorkOrderTaskEdits::assertEditable($workOrder);

        $workOrder->maintenanceTasks()->updateExistingPivot((int) $taskId, [
            'completed' => false,
            'completed_at' => null,
            'completed_by' => null,
            'notes' => null,
        ]);

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_TASK_UNCOMPLETED,
            $workOrder->fresh(),
            null,
            null,
            ['maintenance_task_id' => (int) $taskId]
        );

        return $this->showMessage('Task uncompleted successfully');
    }

    /**
     * Assign PPM work order to a technician.
     */
    public function assign(AssignPpmWorkOrderRequest $request, string $id): JsonResponse
    {
        $workOrder = $this->workOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Work order not found', 404);
        }

        // Ensure this is a PPM work order
        if ($workOrder->work_order_type !== WorkOrderTypeEnum::PPM) {
            return $this->showMessage('This endpoint is only for PPM work orders', 400);
        }

        /** @var \App\Models\WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);

        if (! $workOrder->canAssignPpmTechnician()) {
            return $this->showMessage(
                'This Open PPM assignment window has expired; technician assignment is not allowed',
                422
            );
        }

        $assignedTo = (int) $request->validated()['assigned_to'];
        $assignedBy = $request->user()?->id ?? $workOrder->created_by;

        // Assign the work order
        $workOrder = $this->workOrderService->assign($workOrder, $assignedTo, $assignedBy);

        // Load relationships for response
        $this->workOrderService->loadRelations($workOrder, [
            'site',
            'building',
            'floor',
            'createdBy',
            'reportedBy',
            'assignedTo',
            'assignment.assignedToUser',
            'assignment.assignedByUser',
            'ppmPlan',
            'systemLogs.actor.roles',
        ]);

        return $this->responseResource(
            OpenPpmFromWorkOrderResource::make($workOrder),
            ['message' => 'PPM work order assigned successfully']
        );
    }
}
