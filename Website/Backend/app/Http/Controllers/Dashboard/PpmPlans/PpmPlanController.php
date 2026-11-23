<?php

namespace App\Http\Controllers\Dashboard\PpmPlans;

use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\FrequencyEnum;
use App\Enums\UserRoleEnum;
use App\Exports\PpmPlanDataExport;
use App\Exports\PpmPlanTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\PpmPlans\ImportPpmPlansRequest;
use App\Http\Requests\Dashboard\PpmPlans\StorePpmPlanRequest;
use App\Http\Requests\Dashboard\PpmPlans\UpdatePpmPlanRequest;
use App\Http\Resources\Dashboard\PpmPlanResource;
use App\Http\Resources\Dashboard\UserResource;
use App\Models\Checklist;
use App\Models\PpmPlan;
use App\Models\User;
use App\Services\PpmPlanService;
use App\Support\AssetCategoryHierarchy;
use App\Support\TranslatableSearch;
use App\Services\QueuedImportService;
use App\Traits\HandlesSiteScoping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PpmPlanController extends Controller
{
    use HandlesSiteScoping;

    /**
     * PPM plan controller constructor.
     *
     * @param  \App\Services\PpmPlanService $ppmPlanService
     * @param  \App\Exports\PpmPlanTemplateExport $ppmPlanTemplateExport
     */
    public function __construct(
        private PpmPlanService $ppmPlanService,
        private PpmPlanTemplateExport $ppmPlanTemplateExport,
        private PpmPlanDataExport $ppmPlanDataExport,
        private QueuedImportService $queuedImportService
    ) {
        $this->middleware('current.site')->only(['index', 'store', 'import']);
        $this->middleware('permission:'.PermissionEnum::PPM_VIEW_LIST)->only(['index', 'stats', 'export']);
        $this->middleware('permission:'.PermissionEnum::PPM_VIEW_DETAILS)->only(['show', 'getTechnicians']);
        $this->middleware('permission:'.PermissionEnum::PPM_CREATE_PLAN)->only(['store', 'update', 'destroy', 'downloadTemplate', 'import', 'renew']);
    }

    /**
     * Display a listing of PPM plans. Site-scoped: non-admin sees current site only; admin optional site_id filter.
     */
    public function index(Request $request)
    {
        $plans = $this->ppmPlanService->list(
            withRelations: ['assets', 'site'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->ppmPlansIndexScopeCallback($request)
        );

        $this->ppmPlanService->loadScheduleCompletionForPlans($plans);

        return PpmPlanResource::collection($plans);
    }

    /**
     * Export PPM plans to Excel (same filters/scoping as index). Pagination params are ignored.
     */
    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        $request->query->remove('page');
        $request->query->remove('per_page');

        if (function_exists('ini_set')) {
            @ini_set('memory_limit', '512M');
            @set_time_limit(3600);
        }

        try {
            $query = $this->ppmPlansExportQuery($request);
            $result = $this->ppmPlanDataExport->buildFromQuery($query);
        } catch (\Throwable $e) {
            report($e);

            return $this->showMessage('Export failed: ' . $e->getMessage(), 500);
        }

        $filename = 'ppm_plans_export_' . date('Y-m-d_His') . '.xlsx';

        return response()->download($result['path'], $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Export-Row-Count' => (string) $result['rows'],
        ])->deleteFileAfterSend(true);
    }

    /**
     * Same filters as index list(), without loading the full result set.
     *
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\PpmPlan>
     */
    private function ppmPlansExportQuery(Request $request)
    {
        $query = PpmPlan::query();
        ($this->ppmPlansIndexScopeCallback($request))($query);

        foreach (['frequency', 'status', 'site_id', 'service_class'] as $attribute) {
            $value = $request->input($attribute);
            if ($value !== null && $value !== '') {
                $query->where($attribute, $value);
            }
        }

        $searchKey = $request->input('search_key');
        if ($searchKey !== null && $searchKey !== '') {
            $term = trim((string) $searchKey);
            if ($term !== '') {
                $query->where(function ($q) use ($term) {
                    TranslatableSearch::whereLike($q, 'plan_number', $term);
                    TranslatableSearch::apply($q, ['name'], $term, 'or');
                });
            }
        }

        return $query;
    }

    /**
     * Site scope + optional due filter for list tabs.
     * due_filter values:
     * - due_this_week: next_due within current week
     * - upcoming: next_due after current week
     */
    private function ppmPlansIndexScopeCallback(Request $request): callable
    {
        $dueFilter = $request->input('due_filter');

        $extra = function ($query) use ($dueFilter) {
            if ($dueFilter === 'due_this_week') {
                $startOfWeek = now()->copy()->startOfWeek()->toDateString();
                $endOfWeek = now()->copy()->endOfWeek()->toDateString();
                $query->whereNotNull('next_due')
                    ->whereBetween('next_due', [$startOfWeek, $endOfWeek]);

                return;
            }

            if ($dueFilter === 'upcoming') {
                $endOfWeek = now()->copy()->endOfWeek()->toDateString();
                $query->whereNotNull('next_due')
                    ->whereDate('next_due', '>', $endOfWeek);
            }
        };

        return $this->mergeWithSiteScopeCallback($extra);
    }

    /**
     * Store a newly created PPM plan. Non-admin: site_id from current_site_id.
     */
    public function store(StorePpmPlanRequest $request)
    {
        $data = $request->validated();
        $assetIds = $data['asset_ids'] ?? null;
        unset($data['asset_ids']);

        $checklistIds = $data['checklist_ids'] ?? [];
        unset($data['checklist_ids']);

        // Set site_id for non-admin users
        $this->setSiteIdForCreate($data);

        $plan = $this->ppmPlanService->create($data);

        if (! empty($checklistIds)) {
            $this->ppmPlanService->syncRelations($plan, 'checklists', $checklistIds);
        }

        // If frontend sends explicit asset_ids:
        // - non-empty array => use these assets
        // - empty array or null => derive assets from categories of selected checklists
        if ($request->exists('asset_ids')) {
            if (is_array($assetIds) && ! empty($assetIds)) {
                $this->ppmPlanService->syncRelations($plan, 'assets', $assetIds);
            } elseif (! empty($checklistIds)) {
                $derivedAssetIds = $this->getAssetIdsFromChecklistCategories($checklistIds, $plan->site_id);
                if (! empty($derivedAssetIds)) {
                    $this->ppmPlanService->syncRelations($plan, 'assets', $derivedAssetIds);
                }
            }
        }

        return $this->responseResource(
            PpmPlanResource::make($plan->load(['assets', 'site'])),
            ['message' => 'PPM plan created successfully'],
            201
        );
    }

    /**
     * Display the specified PPM plan with full details.
     *
     * Returns the plan with assets, checklists, each checklist's category and maintenance tasks.
     */
    public function show(string $id)
    {
        $plan = $this->ppmPlanService->findFirst(['id' => $id], null, true);

        if (! $plan) {
            return $this->showMessage('PPM plan not found', 404);
        }

        $this->authorizeSiteAccessFor($plan);

        $this->ppmPlanService->loadRelations($plan, [
            'site',
            'assets',
            'assets.site',
            'assets.category',
            'checklists',
            'checklists.category',
            'checklists.maintenanceTasks',
        ]);

        $this->ppmPlanService->loadScheduleCompletionForPlans($plan);

        return PpmPlanResource::make($plan);
    }

    /**
     * Update the specified PPM plan.
     */
    public function update(UpdatePpmPlanRequest $request, string $id)
    {
        $plan = $this->ppmPlanService->findFirst(['id' => $id], null, true);

        if (! $plan) {
            return $this->showMessage('PPM plan not found', 404);
        }

        $this->authorizeSiteAccessFor($plan);

        $data = $request->validated();
        $assetIds = $data['asset_ids'] ?? null;
        unset($data['asset_ids']);

        $checklistIds = $data['checklist_ids'] ?? null;
        unset($data['checklist_ids']);

        $plan = $this->ppmPlanService->update($plan, $data);

        if (is_array($checklistIds)) {
            $this->ppmPlanService->syncRelations($plan, 'checklists', $checklistIds);
        }

        // Update assets based on request:
        // - if asset_ids provided and non-empty => use them directly
        // - if asset_ids provided and empty array => derive from categories of checklists
        if ($request->has('asset_ids') && is_array($assetIds)) {
            if (! empty($assetIds)) {
                $this->ppmPlanService->syncRelations($plan, 'assets', $assetIds);
            } else {
                $sourceChecklistIds = [];
                if (is_array($checklistIds) && ! empty($checklistIds)) {
                    $sourceChecklistIds = $checklistIds;
                } else {
                    $sourceChecklistIds = $plan->checklists()->pluck('ppm_checklists.id')->all();
                }

                if (! empty($sourceChecklistIds)) {
                    $derivedAssetIds = $this->getAssetIdsFromChecklistCategories($sourceChecklistIds, $plan->site_id);
                    $this->ppmPlanService->syncRelations($plan, 'assets', $derivedAssetIds);
                }
            }
        }

        return $this->responseResource(
            PpmPlanResource::make($plan->load(['assets', 'site'])),
            ['message' => 'PPM plan updated successfully']
        );
    }

    /**
     * Remove the specified PPM plan.
     */
    public function destroy(string $id)
    {
        $plan = $this->ppmPlanService->findFirst(['id' => $id], null, true);

        if (! $plan) {
            return $this->showMessage('PPM plan not found', 404);
        }

        $this->authorizeSiteAccessFor($plan);

        $this->ppmPlanService->delete($plan);

        return $this->showMessage('PPM plan deleted successfully');
    }

    /**
     * Renew a completed PPM plan:
     * - sets status back to ACTIVE
     * - recalculates next_due from last_completed (fallback: today)
     * - does not create work orders immediately
     */
    public function renew(string $id)
    {
        $plan = $this->ppmPlanService->findFirst(['id' => $id], null, true);

        if (! $plan) {
            return $this->showMessage('PPM plan not found', 404);
        }

        $this->authorizeSiteAccessFor($plan);

        if ((int) $plan->status !== PpmPlanStatusEnum::COMPLETED) {
            return $this->showMessage('Only completed PPM plans can be renewed.', 422);
        }

        $anchorDate = $plan->last_completed?->copy() ?? now()->startOfDay();
        $nextDue = $this->nextDueByFrequency($anchorDate, (int) $plan->frequency);

        $plan = $this->ppmPlanService->update($plan, [
            'status' => PpmPlanStatusEnum::ACTIVE,
            'next_due' => $nextDue->toDateString(),
        ]);

        return $this->responseResource(
            PpmPlanResource::make($plan->load(['assets', 'site'])),
            ['message' => 'PPM plan renewed successfully']
        );
    }

    /**
     * Download Excel template for filling PPM plan data.
     * Template includes data validation (dropdowns) for frequency and status.
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        $path = $this->ppmPlanTemplateExport->build();
        $filename = 'ppm_plans_template_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Upload filled PPM plan template (Excel) and create plans.
     * site_id is required in form data; all imported plans are assigned to that site.
     */
    public function import(ImportPpmPlansRequest $request)
    {
        $options = [
            'site_id' => $request->validated('site_id'),
        ];

        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::PPM_PLANS,
            $options,
            (int) $request->user()->id
        );

        return $this->responseData(
            $this->queuedImportService->toAcceptedPayload($batch),
            202
        );
    }

    /**
     * Get technicians for a PPM plan (users with Technician role assigned to the plan's site).
     *
     * Query parameters:
     * - department_id (optional): Filter by department ID
     */
    public function getTechnicians(string $id, Request $request)
    {
        $plan = $this->ppmPlanService->findFirst(['id' => $id], null, true);

        if (! $plan) {
            return $this->showMessage('PPM plan not found', 404);
        }

        if (! $plan->site_id) {
            return $this->showMessage('PPM plan has no site assigned', 400);
        }

        $departmentId = $request->input('department_id');

        // Get all users assigned to this site via site_memberships
        // and filter by Technician role
        // Note: Users are assigned to sites via site_memberships pivot table, not current_site_id
        $query = User::whereHas('assignedSites', function ($query) use ($plan) {
            $query->where('sites.id', $plan->site_id);
        })
            ->whereHas('roles', function ($query) {
                $query->where('name', UserRoleEnum::TECHNICIAN);
            });

        // Filter by department if provided
        if ($departmentId !== null) {
            $departmentId = (int) $departmentId;
            $query->where(function ($deptQuery) use ($departmentId) {
                $deptQuery->where('department_id', $departmentId)
                    ->orWhereHas('assignedDepartments', function ($q) use ($departmentId) {
                        $q->where('departments.id', $departmentId);
                    });
            });
        }

        $technicians = $query
            ->with(['currentSiteById', 'assignedSites', 'assignedDepartments', 'department', 'roles'])
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        return UserResource::collection($technicians);
    }

    /**
     * Get statistics for PPM plans.
     *
     * GET /api/v1/ppm-plans/stats
     *
     * Cards:
     * - total: total number of plans
     * - active: plans with status = ACTIVE
     * - overdue: active plans where next_due < today
     * - due_this_week: active plans where next_due is within the current week
     *
     * Admin:
     * - Optional query param: site_id to filter by site
     *
     * Non-admin:
     * - Automatically scoped to current_site_id.
     */
    public function stats(Request $request)
    {
        $user = $request->user();

        $baseQuery = PpmPlan::query();

        if ($user->isSuperAdminOrCompanyAdmin()) {
            if ($request->has('site_id')) {
                $baseQuery->where('site_id', $request->input('site_id'));
            }
        } else {
            if ($user->current_site_id !== null) {
                $baseQuery->where('site_id', $user->current_site_id);
            } else {
                // No current site assigned, return zeros.
                return $this->responseData([
                    'total' => 0,
                    'active' => 0,
                    'overdue' => 0,
                    'due_this_week' => 0,
                ]);
            }
        }

        $today = now()->toDateString();
        $startOfWeek = now()->copy()->startOfWeek()->toDateString();
        $endOfWeek = now()->copy()->endOfWeek()->toDateString();

        $total = (clone $baseQuery)->count();
        $active = (clone $baseQuery)->where('status', PpmPlanStatusEnum::ACTIVE)->count();
        $overdue = (clone $baseQuery)
            ->where('status', PpmPlanStatusEnum::ACTIVE)
            ->whereDate('next_due', '<', $today)
            ->count();
        $dueThisWeek = (clone $baseQuery)
            ->where('status', PpmPlanStatusEnum::ACTIVE)
            ->whereBetween('next_due', [$startOfWeek, $endOfWeek])
            ->count();

        return $this->responseData([
            'total' => $total,
            'active' => $active,
            'overdue' => $overdue,
            'due_this_week' => $dueThisWeek,
        ]);
    }

    /**
     * Get asset IDs from checklist assignments: direct asset_id or all assets under category_id.
     *
     * @param  array<int, int>  $checklistIds
     * @return array<int, int>
     */
    private function getAssetIdsFromChecklistCategories(array $checklistIds, ?int $siteId): array
    {
        $checklists = Checklist::query()
            ->whereIn('id', $checklistIds)
            ->get(['category_id', 'asset_id']);

        return AssetCategoryHierarchy::assetIdsForChecklists($checklists, $siteId);
    }

    private function nextDueByFrequency(\Carbon\Carbon $from, int $frequency): \Carbon\Carbon
    {
        return match ($frequency) {
            FrequencyEnum::DAILY => $from->copy()->addDay(),
            FrequencyEnum::WEEKLY => $from->copy()->addWeek(),
            FrequencyEnum::MONTHLY => $from->copy()->addMonth(),
            FrequencyEnum::QUARTERLY => $from->copy()->addMonths(3),
            FrequencyEnum::YEARLY => $from->copy()->addYear(),
            default => $from->copy()->addMonth(),
        };
    }
}
