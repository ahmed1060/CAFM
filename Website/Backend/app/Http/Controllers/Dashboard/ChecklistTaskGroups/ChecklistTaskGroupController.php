<?php

namespace App\Http\Controllers\Dashboard\ChecklistTaskGroups;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\ChecklistTaskGroups\StoreChecklistTaskGroupRequest;
use App\Http\Requests\Dashboard\ChecklistTaskGroups\UpdateChecklistTaskGroupRequest;
use App\Http\Resources\Dashboard\ChecklistTaskGroupResource;
use App\Models\ChecklistTaskGroup;
use App\Services\ChecklistTaskGroupService;
use Illuminate\Http\Request;

class ChecklistTaskGroupController extends Controller
{
    public function __construct(
        private ChecklistTaskGroupService $checklistTaskGroupService
    ) {
        $this->middleware('permission:'.PermissionEnum::PPM_VIEW_LIST.'|'.PermissionEnum::PPM_VIEW_DETAILS.'|'.PermissionEnum::PPM_CREATE_PLAN)->only(['index', 'show']);
        $this->middleware('permission:'.PermissionEnum::SETTINGS_MANAGE_TASK_GROUPS)->except(['index', 'show']);
    }

    /**
     * List all task groups (global catalogue for select options).
     */
    public function index(Request $request)
    {
        $groups = $this->checklistTaskGroupService->list(
            withRelations: [],
            withCountRelations: ['maintenanceTasks'],
            orderBy: 'order',
            orderType: 'asc',
            enableDefaultSort: false
        );

        return ChecklistTaskGroupResource::collection($groups);
    }

    public function store(StoreChecklistTaskGroupRequest $request)
    {
        $data = $request->validated();

        if (! isset($data['order'])) {
            $data['order'] = (ChecklistTaskGroup::query()->max('order') ?? 0) + 1;
        }

        $group = $this->checklistTaskGroupService->create($data);
        $this->checklistTaskGroupService->loadRelations($group, ['maintenanceTasks']);

        return $this->responseResource(
            ChecklistTaskGroupResource::make($group),
            ['message' => 'Task group created successfully'],
            201
        );
    }

    public function show(string $id)
    {
        $group = $this->checklistTaskGroupService->findFirst(['id' => $id], null, true);

        if (! $group) {
            return $this->showMessage('Task group not found', 404);
        }

        $this->checklistTaskGroupService->loadRelations($group, ['maintenanceTasks']);

        return ChecklistTaskGroupResource::make($group);
    }

    public function update(UpdateChecklistTaskGroupRequest $request, string $id)
    {
        $group = $this->checklistTaskGroupService->findFirst(['id' => $id], null, true);

        if (! $group) {
            return $this->showMessage('Task group not found', 404);
        }

        $group = $this->checklistTaskGroupService->update($group, $request->validated());
        $this->checklistTaskGroupService->loadRelations($group, ['maintenanceTasks']);

        return $this->responseResource(
            ChecklistTaskGroupResource::make($group),
            ['message' => 'Task group updated successfully']
        );
    }

    public function destroy(string $id)
    {
        $group = $this->checklistTaskGroupService->findFirst(['id' => $id], null, true);

        if (! $group) {
            return $this->showMessage('Task group not found', 404);
        }

        $this->checklistTaskGroupService->delete($group);

        return $this->showMessage('Task group deleted successfully');
    }
}
