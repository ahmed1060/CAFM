<?php

namespace App\Http\Controllers\Dashboard\MaintenanceTasks;

use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Exports\MaintenanceTaskTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\MaintenanceTasks\ImportMaintenanceTasksRequest;
use App\Http\Requests\Dashboard\MaintenanceTasks\StoreMaintenanceTaskRequest;
use App\Http\Requests\Dashboard\MaintenanceTasks\UpdateMaintenanceTaskRequest;
use App\Http\Resources\Dashboard\MaintenanceTaskResource;
use App\Imports\MaintenanceTaskTemplateImport;
use App\Models\Checklist;
use App\Services\MaintenanceTaskService;
use App\Services\QueuedImportService;
use App\Traits\HandlesSiteScoping;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MaintenanceTaskController extends Controller
{
    use HandlesSiteScoping;

    /**
     * Maintenance task controller constructor.
     *
     * @param  \App\Services\MaintenanceTaskService $maintenanceTaskService
     * @param  \App\Exports\MaintenanceTaskTemplateExport $maintenanceTaskTemplateExport
     * @param  \App\Imports\MaintenanceTaskTemplateImport $maintenanceTaskTemplateImport
     */
    public function __construct(
        private MaintenanceTaskService $maintenanceTaskService,
        private MaintenanceTaskTemplateExport $maintenanceTaskTemplateExport,
        private MaintenanceTaskTemplateImport $maintenanceTaskTemplateImport,
        private QueuedImportService $queuedImportService
    ) {
        $this->middleware('permission:'.PermissionEnum::PPM_VIEW_LIST.'|'.PermissionEnum::PPM_CREATE_PLAN)->only('index');
        $this->middleware('permission:'.PermissionEnum::PPM_VIEW_DETAILS.'|'.PermissionEnum::PPM_CREATE_PLAN)->only('show');
        $this->middleware('permission:'.PermissionEnum::PPM_CREATE_PLAN)->except(['index', 'show']);
    }

    /**
     * Download Excel template for filling maintenance task data.
     * Template includes PPM Checklists sheet for reference.
     */
    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $path = $this->maintenanceTaskTemplateExport->build($this->siteIdForImport($request));
        $filename = 'maintenance_tasks_template_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Upload filled maintenance task template (Excel) and create tasks in maintenance_tasks table.
     */
    public function import(ImportMaintenanceTasksRequest $request)
    {
        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::MAINTENANCE_TASKS,
            ['site_id' => $this->siteIdForImport($request)],
            (int) $request->user()->id
        );

        return $this->responseData(
            $this->queuedImportService->toAcceptedPayload($batch),
            202
        );
    }

    /**
     * Display a listing of maintenance tasks.
     */
    public function index(Request $request)
    {
        $checklistId = $request->query('checklist_id');
        $siteScope = $this->getChecklistSiteScopeCallback('checklist');

        $tasks = $this->maintenanceTaskService->list(
            withRelations: ['checklist'],
            orderBy: 'order',
            orderType: 'asc',
            enableDefaultSort: false,
            callback: function ($query) use ($siteScope, $checklistId) {
                $siteScope($query);
                if ($checklistId) {
                    $query->where('checklist_id', $checklistId);
                }
            }
        );

        return MaintenanceTaskResource::collection($tasks);
    }

    /**
     * Store a newly created maintenance task.
     */
    public function store(StoreMaintenanceTaskRequest $request)
    {
        $data = $request->validated();
        $this->authorizeChecklistAccess(Checklist::query()->findOrFail($data['checklist_id']), true);

        // Set default order if not provided
        if (! isset($data['order'])) {
            $maxOrder = \App\Models\MaintenanceTask::where('checklist_id', $data['checklist_id'])
                ->max('order') ?? 0;
            $data['order'] = $maxOrder + 1;
        }

        $task = $this->maintenanceTaskService->create($data);

        return $this->responseResource(
            MaintenanceTaskResource::make($task->load(['checklist', 'taskGroup'])),
            ['message' => 'Maintenance task created successfully'],
            201
        );
    }

    /**
     * Display the specified maintenance task.
     */
    public function show(string $id)
    {
        $task = $this->maintenanceTaskService->findFirst(['id' => $id], null, true);

        if (! $task) {
            return $this->showMessage('Maintenance task not found', 404);
        }

        $this->authorizeSiteAccessFor($task->checklist);

        $this->maintenanceTaskService->loadRelations($task, ['checklist', 'taskGroup']);

        return MaintenanceTaskResource::make($task);
    }

    /**
     * Update the specified maintenance task.
     */
    public function update(UpdateMaintenanceTaskRequest $request, string $id)
    {
        $task = $this->maintenanceTaskService->findFirst(['id' => $id], null, true);

        if (! $task) {
            return $this->showMessage('Maintenance task not found', 404);
        }

        if ($task->checklist === null) {
            $this->authorizeSiteAccessFor(null);
        } else {
            $this->authorizeChecklistAccess($task->checklist, true);
        }

        $data = $request->validated();
        if (isset($data['checklist_id'])) {
            $this->authorizeChecklistAccess(Checklist::query()->findOrFail($data['checklist_id']), true);
        }

        $task = $this->maintenanceTaskService->update($task, $data);

        return $this->responseResource(
            MaintenanceTaskResource::make($task->load(['checklist', 'taskGroup'])),
            ['message' => 'Maintenance task updated successfully']
        );
    }

    /**
     * Remove the specified maintenance task.
     */
    public function destroy(string $id)
    {
        $task = $this->maintenanceTaskService->findFirst(['id' => $id], null, true);

        if (! $task) {
            return $this->showMessage('Maintenance task not found', 404);
        }

        if ($task->checklist === null) {
            $this->authorizeSiteAccessFor(null);
        } else {
            $this->authorizeChecklistAccess($task->checklist, true);
        }

        $this->maintenanceTaskService->delete($task);

        return $this->showMessage('Maintenance task deleted successfully');
    }
}
