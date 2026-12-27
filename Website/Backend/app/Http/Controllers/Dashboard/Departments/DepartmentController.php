<?php

namespace App\Http\Controllers\Dashboard\Departments;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Departments\StoreDepartmentRequest;
use App\Http\Requests\Dashboard\Departments\UpdateDepartmentRequest;
use App\Http\Resources\Dashboard\DepartmentResource;
use App\Models\Department;
use App\Models\DepartmentCategory;
use App\Models\User;
use App\Services\DepartmentService;
use App\Support\UserCompanies;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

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
        $this->middleware('permission:'.PermissionEnum::DEPARTMENTS_VIEW_DETAILS)->only(['show', 'categories']);
        $this->middleware('permission:'.PermissionEnum::DEPARTMENTS_CREATE)->only(['store']);
        $this->middleware('permission:'.PermissionEnum::DEPARTMENTS_EDIT)->only(['update', 'storeCategory', 'updateCategory', 'destroyCategory']);
        $this->middleware('permission:'.PermissionEnum::DEPARTMENTS_DELETE)->only(['destroy']);
    }

    /**
     * Display a listing of departments.
     */
    public function index()
    {
        // P1-30 (D2): only the departments of the user's companies (a super admin sees all).
        $departments = $this->departmentService->list(
            withRelations: ['assignedUsers', 'users', 'sites:id', 'categories'],
            orderBy: 'created_at',
            orderType: 'desc',
            // A deleted company's departments are left out: there is nothing left to use them for.
            callback: fn ($query) => $this->scopeToCompanies($query, request()->user())
                ->where(fn ($live) => $live->whereNull('departments.company_id')->orWhereHas('company')),
        );

        return DepartmentResource::collection($departments);
    }

    /**
     * P1-19 (contract C2): the departments a request form may offer. Allowed for every
     * role that can create a request, so client users no longer need departments.view_list.
     * P1-30 (D2): only the active departments of the user's companies.
     * P1-31 (D1): only those offered at the site (`site_id`, else the user's current site),
     * each with its active categories.
     */
    public function options(Request $request): JsonResponse
    {
        $query = $this->scopeToCompanies(Department::query(), $request->user())
            ->where('active', true);

        $siteId = filter_var($request->query('site_id'), FILTER_VALIDATE_INT);
        $siteId = $siteId !== false ? $siteId : $request->user()->current_site_id;
        if ($siteId !== null) {
            Gate::authorize('access-site', (int) $siteId);
            $query->whereExists(fn ($offer) => $offer
                ->from('department_site')
                ->whereColumn('department_site.department_id', 'departments.id')
                ->where('department_site.site_id', (int) $siteId));
        }

        $departments = $query
            ->with(['categories' => fn ($categories) => $categories->where('active', true)])
            ->orderBy('id')
            ->get(['id', 'name', 'code', 'service_class']);

        return response()->json([
            'data' => $departments->map(fn (Department $department): array => [
                'id' => $department->id,
                'name' => $department->getTranslations('name'),
                'code' => $department->code,
                'service_class' => $department->service_class,
                'categories' => $department->categories->map(fn (DepartmentCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->getTranslations('name'),
                ])->values(),
            ])->values(),
        ]);
    }

    /**
     * Store a newly created department.
     */
    public function store(StoreDepartmentRequest $request)
    {
        $department = $this->departmentService->create($request->departmentData());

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
        $department = $this->departmentService->findFirst(
            ['id' => $id],
            fn ($query) => $this->scopeToCompanies($query, request()->user()),
            true
        );

        if (! $department) {
            return $this->showMessage('Department not found', 404);
        }

        $this->departmentService->loadRelations($department, ['users', 'categories']);

        return DepartmentResource::make($department);
    }

    /**
     * Update the specified department.
     */
    public function update(UpdateDepartmentRequest $request, string $id)
    {
        $department = $this->departmentService->findFirst(
            ['id' => $id],
            fn ($query) => $this->scopeToCompanies($query, request()->user()),
            true
        );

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
        $department = $this->departmentService->findFirst(
            ['id' => $id],
            fn ($query) => $this->scopeToCompanies($query, request()->user()),
            true
        );

        if (! $department) {
            return $this->showMessage('Department not found', 404);
        }

        $this->departmentService->delete($department);

        return $this->showMessage('Department deleted successfully');
    }

    /**
     * P1-31 (D1): a department's categories, inactive ones included.
     */
    public function categories(string $id): JsonResponse
    {
        $department = $this->findScoped($id);
        if (! $department) {
            return $this->showMessage('Department not found', 404);
        }

        return response()->json(['data' => $department->categories()->get()->map(fn (DepartmentCategory $category) => $this->categoryData($category))->values()]);
    }

    /**
     * P1-31 (D1): add a category to a department.
     */
    public function storeCategory(Request $request, string $id): JsonResponse
    {
        $department = $this->findScoped($id);
        if (! $department) {
            return $this->showMessage('Department not found', 404);
        }

        $data = $request->validate($this->categoryRules(required: true));
        $category = $department->categories()->create($data);

        return response()->json(['message' => 'Category created successfully', 'data' => $this->categoryData($category->fresh())], 201);
    }

    /**
     * P1-31 (D1): rename, reorder or switch a category on or off.
     */
    public function updateCategory(Request $request, string $id, string $categoryId): JsonResponse
    {
        $category = $this->findScopedCategory($id, $categoryId);
        if (! $category) {
            return $this->showMessage('Category not found', 404);
        }

        $category->update($request->validate($this->categoryRules(required: false)));

        return response()->json(['message' => 'Category updated successfully', 'data' => $this->categoryData($category->fresh())]);
    }

    /**
     * P1-31 (D1): remove a category. Requests that used it keep it in their history.
     */
    public function destroyCategory(string $id, string $categoryId): JsonResponse
    {
        $category = $this->findScopedCategory($id, $categoryId);
        if (! $category) {
            return $this->showMessage('Category not found', 404);
        }

        $category->delete();

        return $this->showMessage('Category deleted successfully');
    }

    private function findScoped(string $id): ?Department
    {
        return $this->scopeToCompanies(Department::query(), request()->user())->whereKey($id)->first();
    }

    private function findScopedCategory(string $id, string $categoryId): ?DepartmentCategory
    {
        $department = $this->findScoped($id);

        return $department?->categories()->whereKey($categoryId)->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function categoryRules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'name' => [$presence, 'array'],
            'name.en' => [Rule::requiredIf($required || request()->has('name')), 'string', 'max:255'],
            'name.ar' => [Rule::requiredIf($required || request()->has('name')), 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function categoryData(DepartmentCategory $category): array
    {
        return [
            'id' => $category->id,
            'department_id' => $category->department_id,
            'name' => $category->getTranslations('name'),
            'active' => $category->active,
            'sort_order' => $category->sort_order,
        ];
    }

    /**
     * P1-30 (D2): limit a department query to the user's companies. Someone with no company
     * sees none; a super admin sees all.
     *
     * @template TQuery of \Illuminate\Database\Eloquent\Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    private function scopeToCompanies($query, ?User $user)
    {
        $companyIds = UserCompanies::of($user);

        if ($companyIds === null) {
            return $query;
        }

        return $companyIds === []
            ? $query->whereRaw('0 = 1')
            : $query->whereIn('departments.company_id', $companyIds);
    }
}
