<?php

namespace App\Http\Controllers\Dashboard\PpmPlans;

use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Enums\PpmPlanStatusEnum;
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
use App\Services\QueuedImportService;
use App\Support\AssetCategoryHierarchy;
use App\Support\PpmPlanDepartment;
use App\Support\PpmPlanSiteLinks;
use App\Support\PublicErrorMessage;
use App\Support\TranslatableSearch;
use App\Support\WorkOrderVisibility;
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
        $this->middleware('permission:'.PermissionEnum::PPM_EXPORT)->only('export');
        $this->middleware('permission:'.PermissionEnum::PPM_VIEW_DETAILS)->only(['show', 'getTechnicians']);
        $this->middleware('permission:'.PermissionEnum::PPM_CREATE_PLAN)->only(['store', 'update', 'destroy', 'downloadTemplate', 'import', 'renew']);
    }

    /**
     * Display a listing of PPM plans. Site-scoped: non-admin sees current site only; admin optional site_id filter.
     */
    public function index(Request $request)
    {
        $plans = $this->ppmPlanService->list(
            withRelations: ['assets', 'site', 'creator', 'editor', 'department', 'departmentCategory'],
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
            return $this->showMessage(PublicErrorMessage::for($e, 'Export failed.'), 500);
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

        foreach (['frequency', 'status', 'site_id', 'department_id', 'service_class'] as $attribute) {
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

        // P1-32 (D4): company admins and supervisors see only their own departments' plans.
        $user = $request->user();
        $scoped = function ($query) use ($extra, $user) {
            $extra($query);
            WorkOrderVisibility::scopeDepartment($query, $user);
        };

        return $this->mergeWithSiteScopeCallback($scoped);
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

        // P1-32 (D3): the department must fit the plan's site and the user's own departments.
        $data['department_category_id'] = $data['department_category_id'] ?? null;
        PpmPlanDepartment::assert(
            (int) $data['department_id'],
            $data['department_category_id'] !== null ? (int) $data['department_category_id'] : null,
            isset($data['site_id']) ? (int) $data['site_id'] : null,
            $request->user(),
        );

        // P1-33 (INT-02): the plan has a site, and its assets and checklists are at that site.
        PpmPlanSiteLinks::assert(
            isset($data['site_id']) ? (int) $data['site_id'] : null,
            is_array($assetIds) ? $assetIds : [],
            $checklistIds,
        );
        // P1-34 (INT-16): every asset chosen by hand needs a checklist that covers it.
        if (is_array($assetIds) && $assetIds !== []) {
            PpmPlanSiteLinks::assertAssetsCovered($assetIds, $checklistIds);
        }

        // Merge #12: a plan counted per machine holds Industrial assets only (chosen or derived).
        \App\Services\Industrial\RunningHoursSchedule::assertIndustrialOnly(
            ($data['hours_interval'] ?? null) !== null || ($data['calendar_every'] ?? null) !== null,
            is_array($assetIds) && $assetIds !== []
                ? $assetIds
                : ($request->exists('asset_ids') && ! empty($checklistIds) && isset($data['site_id'])
                    ? $this->getAssetIdsFromChecklistCategories($checklistIds, (int) $data['site_id'])
                    : []),
        );

        // Owner decision (Dec 22): a plan counted per machine needs a checklist.
        \App\Services\Industrial\RunningHoursSchedule::assertHasChecklist(
            ($data['hours_interval'] ?? null) !== null || ($data['calendar_every'] ?? null) !== null,
            is_array($checklistIds) ? $checklistIds : [],
        );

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
            PpmPlanResource::make($plan->load(['assets', 'site', 'creator', 'editor', 'department', 'departmentCategory'])),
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
            'creator',
            'editor',
            'department',
            'departmentCategory',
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
        $this->authorizeDestinationSite($data);
        $assetIds = $data['asset_ids'] ?? null;
        unset($data['asset_ids']);

        $checklistIds = $data['checklist_ids'] ?? null;
        unset($data['checklist_ids']);

        $data = $this->ppmPlanService->withCheckedDepartment($plan, $data, $request->user());

        // P1-33 (INT-02): after the update the plan still has a site, and the assets and
        // checklists it keeps (sent now, or already linked) are at that site.
        $siteId = array_key_exists('site_id', $data)
            ? ($data['site_id'] !== null ? (int) $data['site_id'] : null)
            : ($plan->site_id !== null ? (int) $plan->site_id : null);
        PpmPlanSiteLinks::assert(
            $siteId,
            is_array($assetIds) && $assetIds !== []
                ? $assetIds
                : ($request->has('asset_ids') ? [] : $plan->assets()->pluck('assets.id')->all()),
            is_array($checklistIds) ? $checklistIds : $plan->checklists()->pluck('ppm_checklists.id')->all(),
        );

        // P1-34 (INT-16): when the assets or checklists change, every asset the plan keeps
        // needs a checklist that covers it. Edits that leave both alone are not blocked by
        // older plans that break this rule.
        if (is_array($assetIds) && $assetIds !== [] || is_array($checklistIds)) {
            PpmPlanSiteLinks::assertAssetsCovered(
                is_array($assetIds) && $assetIds !== []
                    ? $assetIds
                    : ($request->has('asset_ids') ? [] : $plan->assets()->pluck('assets.id')->all()),
                is_array($checklistIds) ? $checklistIds : $plan->checklists()->pluck('ppm_checklists.id')->all(),
            );
        }

        // Merge #12: a plan counted per machine holds Industrial assets only, after this edit.
        $machineSchedule = (array_key_exists('hours_interval', $data) ? $data['hours_interval'] : $plan->hours_interval) !== null
            || (array_key_exists('calendar_every', $data) ? $data['calendar_every'] : $plan->calendar_every) !== null;
        if ($machineSchedule) {
            if ($request->has('asset_ids') && is_array($assetIds)) {
                $sourceChecklistIds = is_array($checklistIds) ? $checklistIds : $plan->checklists()->pluck('ppm_checklists.id')->all();
                $finalAssetIds = $assetIds !== []
                    ? $assetIds
                    : ($sourceChecklistIds === [] || $siteId === null ? [] : $this->getAssetIdsFromChecklistCategories($sourceChecklistIds, $siteId));
            } else {
                $finalAssetIds = $plan->assets()->pluck('assets.id')->all();
            }
            \App\Services\Industrial\RunningHoursSchedule::assertIndustrialOnly(true, $finalAssetIds);

            // Owner decision (Dec 22): a plan counted per machine needs a checklist. Checked when the
            // checklists or the schedule change, so an older plan's other edits aren't blocked.
            if (is_array($checklistIds) || array_key_exists('hours_interval', $data) || array_key_exists('calendar_every', $data)) {
                \App\Services\Industrial\RunningHoursSchedule::assertHasChecklist(
                    true,
                    is_array($checklistIds) ? $checklistIds : $plan->checklists()->pluck('ppm_checklists.id')->all(),
                );
            }
        }

        $plan = $this->ppmPlanService->update($plan, $data);

        // P1-28 (DB-09): a list that was sent replaces the old one, even when it is empty.
        if (is_array($checklistIds)) {
            $this->ppmPlanService->replaceRelations($plan, 'checklists', $checklistIds);
        }

        // Update assets based on request:
        // - if asset_ids provided and non-empty => use them directly
        // - if asset_ids provided and empty array => derive from categories of checklists
        //   (no checklists, or none matching an asset, leaves the plan with no assets)
        if ($request->has('asset_ids') && is_array($assetIds)) {
            if (! empty($assetIds)) {
                $this->ppmPlanService->replaceRelations($plan, 'assets', $assetIds);
            } else {
                $sourceChecklistIds = is_array($checklistIds)
                    ? $checklistIds
                    : $plan->checklists()->pluck('ppm_checklists.id')->all();

                $derivedAssetIds = $sourceChecklistIds === []
                    ? []
                    : $this->getAssetIdsFromChecklistCategories($sourceChecklistIds, $plan->site_id);
                $this->ppmPlanService->replaceRelations($plan, 'assets', $derivedAssetIds);
            }
        }

        return $this->responseResource(
            PpmPlanResource::make($plan->load(['assets', 'site', 'creator', 'editor', 'department', 'departmentCategory'])),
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
            PpmPlanResource::make($plan->load(['assets', 'site', 'creator', 'editor', 'department', 'departmentCategory'])),
            ['message' => 'PPM plan renewed successfully']
        );
    }

    /**
     * Download Excel template for filling PPM plan data.
     * Template includes data validation (dropdowns) for frequency and status.
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        $path = $this->ppmPlanTemplateExport->build(request()->user()->getAllowedSiteIds());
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
            'site_id' => $this->resolveAuthorizedSiteId($request->validated('site_id')),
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

        $this->authorizeSiteAccessFor($plan);

        if (! $plan->site_id) {
            return $this->showMessage('PPM plan has no site assigned', 400);
        }

        // P1-32 (B7): a plan with a department only offers that department's technicians.
        $departmentId = $plan->department_id ?? $request->input('department_id');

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
     * Get PPM plan statistics using the same site scope as the list.
     */
    public function stats()
    {
        $user = request()->user();
        $siteScope = $this->getSiteScopeCallback();

        // P1-32 (D4): the same department scope as the list.
        return $this->responseWithData($this->ppmPlanService->stats(function ($query) use ($siteScope, $user) {
            $siteScope($query);
            WorkOrderVisibility::scopeDepartment($query, $user);
        }));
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
        // P1-28 (DB-08): one period later, without month overflow (31 Jan -> 28/29 Feb).
        return \App\Support\PpmSchedule::step($from, $frequency, 1);
    }
}
