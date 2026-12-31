<?php

namespace App\Http\Controllers\Dashboard\WorkPermitTasks;

use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Exports\WorkPermitTaskTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\WorkPermitTasks\ImportWorkPermitTasksRequest;
use App\Http\Requests\Dashboard\WorkPermitTasks\StoreWorkPermitTaskRequest;
use App\Http\Requests\Dashboard\WorkPermitTasks\UpdateWorkPermitTaskRequest;
use App\Http\Resources\Dashboard\WorkPermitTaskResource;
use App\Imports\WorkPermitTaskTemplateImport;
use App\Models\WorkPermit;
use App\Services\QueuedImportService;
use App\Services\WorkPermitTaskService;
use App\Traits\HandlesSiteScoping;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WorkPermitTaskController extends Controller
{
    use HandlesSiteScoping;

    /**
     * Work permit task controller constructor.
     *
     * @param  \App\Services\WorkPermitTaskService $workPermitTaskService
     * @param  \App\Exports\WorkPermitTaskTemplateExport $workPermitTaskTemplateExport
     * @param  \App\Imports\WorkPermitTaskTemplateImport $workPermitTaskTemplateImport
     */
    public function __construct(
        private WorkPermitTaskService $workPermitTaskService,
        private WorkPermitTaskTemplateExport $workPermitTaskTemplateExport,
        private WorkPermitTaskTemplateImport $workPermitTaskTemplateImport,
        private QueuedImportService $queuedImportService
    ) {
        $this->middleware('permission:'.PermissionEnum::WORK_PERMIT_TASKS_VIEW_LIST)->only(['index']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMIT_TASKS_VIEW_DETAILS)->only(['show']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMIT_TASKS_CREATE)->only(['store']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMIT_TASKS_EDIT)->only(['update']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMIT_TASKS_DELETE)->only(['destroy']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMIT_TASKS_IMPORT_BULK)->only(['downloadTemplate', 'import']);
    }

    /**
     * Download Excel template for work permit tasks import.
     */
    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $path = $this->workPermitTaskTemplateExport->build($this->siteIdForImport($request));
        $filename = 'work_permit_tasks_template_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Import work permit tasks from uploaded Excel template.
     */
    public function import(ImportWorkPermitTasksRequest $request)
    {
        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::WORK_PERMIT_TASKS,
            ['site_id' => $this->siteIdForImport($request)],
            (int) $request->user()->id
        );

        return $this->responseData(
            $this->queuedImportService->toAcceptedPayload($batch),
            202
        );
    }

    /**
     * Display a listing of work permit tasks.
     */
    public function index(Request $request)
    {
        $workPermitId = $request->query('work_permit_id');
        $siteScope = $this->getSiteScopeCallback('workPermit');

        $tasks = $this->workPermitTaskService->list(
            withRelations: ['workPermit'],
            orderBy: 'order',
            orderType: 'asc',
            enableDefaultSort: false,
            callback: function ($query) use ($siteScope, $workPermitId) {
                $siteScope($query);
                if ($workPermitId) {
                    $query->where('work_permit_id', $workPermitId);
                }
            }
        );

        return WorkPermitTaskResource::collection($tasks);
    }

    /**
     * Store a newly created work permit task.
     */
    public function store(StoreWorkPermitTaskRequest $request)
    {
        $data = $request->validated();
        $this->authorizeSiteAccessFor(WorkPermit::query()->findOrFail($data['work_permit_id']));

        // Set default order if not provided
        if (! isset($data['order'])) {
            $maxOrder = \App\Models\WorkPermitTask::where('work_permit_id', $data['work_permit_id'])
                ->max('order') ?? 0;
            $data['order'] = $maxOrder + 1;
        }

        $task = $this->workPermitTaskService->create($data);

        return $this->responseResource(
            WorkPermitTaskResource::make($task->load('workPermit')),
            ['message' => 'Work permit task created successfully'],
            201
        );
    }

    /**
     * Display the specified work permit task.
     */
    public function show(string $id)
    {
        $task = $this->workPermitTaskService->findFirst(['id' => $id], null, true);

        if (! $task) {
            return $this->showMessage('Work permit task not found', 404);
        }

        $this->authorizeSiteAccessFor($task->workPermit);

        $this->workPermitTaskService->loadRelations($task, ['workPermit']);

        return WorkPermitTaskResource::make($task);
    }

    /**
     * Update the specified work permit task.
     */
    public function update(UpdateWorkPermitTaskRequest $request, string $id)
    {
        $task = $this->workPermitTaskService->findFirst(['id' => $id], null, true);

        if (! $task) {
            return $this->showMessage('Work permit task not found', 404);
        }

        $this->authorizeSiteAccessFor($task->workPermit);

        $data = $request->validated();
        if (isset($data['work_permit_id'])) {
            $this->authorizeSiteAccessFor(WorkPermit::query()->findOrFail($data['work_permit_id']));
        }

        $task = $this->workPermitTaskService->update($task, $data);

        return $this->responseResource(
            WorkPermitTaskResource::make($task->load('workPermit')),
            ['message' => 'Work permit task updated successfully']
        );
    }

    /**
     * Remove the specified work permit task.
     */
    public function destroy(string $id)
    {
        $task = $this->workPermitTaskService->findFirst(['id' => $id], null, true);

        if (! $task) {
            return $this->showMessage('Work permit task not found', 404);
        }

        $this->authorizeSiteAccessFor($task->workPermit);

        $this->workPermitTaskService->delete($task);

        return $this->showMessage('Work permit task deleted successfully');
    }
}
