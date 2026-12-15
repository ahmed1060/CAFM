<?php

namespace App\Http\Controllers\Dashboard\Departments;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Departments\StoreDepartmentRequest;
use App\Http\Requests\Dashboard\Departments\UpdateDepartmentRequest;
use App\Http\Resources\Dashboard\DepartmentResource;
use App\Models\Department;
use App\Services\DepartmentService;
use Illuminate\Http\JsonResponse;

class DepartmentController extends Controller
{
    /**
     * Department controller constructor.
     *
     * @param  \App\Services\DepartmentService $departmentService
     */
    public function __construct(
        private DepartmentService $departmentService
    ) {
        $this->middleware('permission:'.PermissionEnum::DEPARTMENTS_VIEW_LIST)->only(['index']);
        $this->middleware('permission:'.PermissionEnum::CORRECTIVE_CREATE)->only(['options']);
        $this->middleware('permission:'.PermissionEnum::DEPARTMENTS_VIEW_DETAILS)->only(['show']);
        $this->middleware('permission:'.PermissionEnum::DEPARTMENTS_CREATE)->only(['store']);
        $this->middleware('permission:'.PermissionEnum::DEPARTMENTS_EDIT)->only(['update']);
        $this->middleware('permission:'.PermissionEnum::DEPARTMENTS_DELETE)->only(['destroy']);
    }

    /**
     * Display a listing of departments.
     */
    public function index()
    {
        $departments = $this->departmentService->list(
            withRelations: ['users'],
            orderBy: 'created_at',
            orderType: 'desc'
        );

        return DepartmentResource::collection($departments);
    }

    /**
     * P1-19 (contract C2): the departments a request form may offer. Allowed for every
     * role that can create a request, so client users no longer need departments.view_list.
     * Until P1-30/P1-31/P1-32 add company owners, site offerings and categories, this is
     * every active department and categories is empty.
     */
    public function options(): JsonResponse
    {
        $departments = Department::query()
            ->where('active', true)
            ->orderBy('id')
            ->get(['id', 'name']);

        return response()->json([
            'data' => $departments->map(fn (Department $department): array => [
                'id' => $department->id,
                'name' => $department->getTranslations('name'),
                'categories' => [],
            ])->values(),
        ]);
    }

    /**
     * Store a newly created department.
     */
    public function store(StoreDepartmentRequest $request)
    {
        $department = $this->departmentService->create($request->validated());

        return $this->responseResource(
            DepartmentResource::make($department),
            ['message' => 'Department created successfully'],
            201
        );
    }

    /**
     * Display the specified department.
     */
    public function show(string $id)
    {
        $department = $this->departmentService->findFirst(['id' => $id], null, true);

        if (! $department) {
            return $this->showMessage('Department not found', 404);
        }

        $this->departmentService->loadRelations($department, ['users']);

        return DepartmentResource::make($department);
    }

    /**
     * Update the specified department.
     */
    public function update(UpdateDepartmentRequest $request, string $id)
    {
        $department = $this->departmentService->findFirst(['id' => $id], null, true);

        if (! $department) {
            return $this->showMessage('Department not found', 404);
        }

        $department = $this->departmentService->update($department, $request->validated());

        return $this->responseResource(
            DepartmentResource::make($department),
            ['message' => 'Department updated successfully']
        );
    }

    /**
     * Remove the specified department.
     */
    public function destroy(string $id)
    {
        $department = $this->departmentService->findFirst(['id' => $id], null, true);

        if (! $department) {
            return $this->showMessage('Department not found', 404);
        }

        $this->departmentService->delete($department);

        return $this->showMessage('Department deleted successfully');
    }
}
