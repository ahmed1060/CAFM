<?php

namespace App\Http\Controllers\Dashboard\Checklists;

use App\Enums\FrequencyEnum;
use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Exports\ChecklistCsvExport;
use App\Exports\ChecklistTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Checklists\ImportChecklistsRequest;
use App\Http\Requests\Dashboard\Checklists\StoreChecklistRequest;
use App\Http\Requests\Dashboard\Checklists\UpdateChecklistRequest;
use App\Http\Resources\Dashboard\ChecklistResource;
use App\Models\Asset;
use App\Models\Checklist;
use App\Services\ChecklistService;
use App\Services\QueuedImportService;
use App\Support\PublicErrorMessage;
use App\Support\TranslatableSearch;
use App\Traits\HandlesSiteScoping;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ChecklistController extends Controller
{
    use HandlesSiteScoping;

    /**
     * Checklist controller constructor.
     *
     * @param  \App\Services\ChecklistService $checklistService
     * @param  \App\Exports\ChecklistTemplateExport $checklistTemplateExport
     */
    public function __construct(
        private ChecklistService $checklistService,
        private ChecklistTemplateExport $checklistTemplateExport,
        private ChecklistCsvExport $checklistCsvExport,
        private QueuedImportService $queuedImportService
    ) {
        $this->middleware('permission:'.PermissionEnum::PPM_VIEW_LIST.'|'.PermissionEnum::PPM_CREATE_PLAN)->only(['index', 'stats']);
        $this->middleware('permission:'.PermissionEnum::PPM_VIEW_DETAILS.'|'.PermissionEnum::PPM_CREATE_PLAN)->only('show');
        $this->middleware('permission:'.PermissionEnum::PPM_CREATE_PLAN)->except(['index', 'stats', 'show']);
        $this->middleware('permission:'.PermissionEnum::PPM_EXPORT)->only('export');
    }

    /**
     * Download Excel template for filling PPM checklist data.
     * Template includes Checklists sheet, Categories sheet, Assets reference sheet, and Options.
     * Assets sheet is limited to the current site (or site_id query) when available.
     */
    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $siteId = $this->resolveSiteIdForTemplate($request);

        $path = $this->checklistTemplateExport->build(array_filter([
            'site_id' => $siteId,
        ]));
        $filename = 'checklists_template_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function resolveSiteIdForTemplate(Request $request): ?int
    {
        return $this->resolveAuthorizedSiteId($request->filled('site_id') ? $request->integer('site_id') : null);
    }

    /**
     * Upload filled checklist template (Excel) and create checklists in ppm_checklists table.
     * Optional: site_id (onboarding/upload site). Non-admin: uses current_site_id when site_id not provided.
     */
    public function import(ImportChecklistsRequest $request)
    {
        $user = $request->user();

        $siteId = $this->resolveAuthorizedSiteId($request->validated('site_id'));

        $options = array_filter(['site_id' => $siteId]);

        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::CHECKLISTS,
            $options,
            (int) $user->id
        );

        return $this->responseData(
            $this->queuedImportService->toAcceptedPayload($batch),
            202
        );
    }

    /**
     * Display a listing of checklists.
     *
     * Default list is lightweight (no maintenance tasks payload) to avoid memory issues.
     * Pass include_tasks=1 to eager-load full maintenance tasks (e.g. checklist management UI).
     */
    public function index(Request $request)
    {
        $includeTasks = $request->boolean('include_tasks');

        $withRelations = [
            'category.parent.parent',
            'asset:id,serial_number,name,site_id',
            'sites:id,name',
            ...$this->planFrequencyRelation(),
        ];

        if ($includeTasks) {
            $withRelations[] = 'maintenanceTasks.taskGroup';
        }

        $checklists = $this->checklistService->list(
            withRelations: $withRelations,
            withCountRelations: $includeTasks ? [] : ['maintenanceTasks'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: function ($query) use ($request) {
                ($this->getChecklistSiteScopeCallback())($query);

                $user = $request->user();

                if ($user?->isSuperAdmin()
                    && ! $request->filled('site_id')
                    && $user->current_site_id !== null
                ) {
                    $siteId = (int) $user->current_site_id;
                    $query->whereHas('sites', fn ($sites) => $sites->where('sites.id', $siteId));
                }

                if ($request->filled('frequency')) {
                    $this->wherePlanFrequency($query, (array) $request->input('frequency'));
                }
            }
        );

        return ChecklistResource::collection($checklists);
    }

    /**
     * Assets for checklist dropdowns (create/edit form or list filter).
     *
     * Query params:
     * - search_key: optional text search (asset serial/name, manufacturer, model)
     * - site_id: optional site filter (honours user site access)
     * - scope: all (default) | linked — linked = only assets already assigned on a checklist
     * - per_page: max 200, default 100
     */
    public function filterAssets(Request $request)
    {
        $searchKey = trim((string) $request->input('search_key', ''));
        $scope = strtolower(trim((string) $request->input('scope', 'all')));
        $limit = min(max((int) $request->input('per_page', 100), 1), 100);

        $query = Asset::query()->select(['id', 'serial_number', 'name', 'site_id']);
        $siteScope = $this->getSiteScopeCallback();
        $siteScope($query);

        $checklists = Checklist::query()->whereNotNull('asset_id');
        ($this->getChecklistSiteScopeCallback())($checklists);

        if ($scope === 'linked') {
            $linkedAssetIds = (clone $checklists)
                ->distinct()
                ->pluck('asset_id');

            if ($linkedAssetIds->isEmpty()) {
                return $this->responseData(['data' => []]);
            }

            $query->whereIn('id', $linkedAssetIds);
        }

        if ($searchKey !== '') {
            $matchingChecklistAssetIds = (clone $checklists)
                ->where(function ($q) use ($searchKey) {
                    TranslatableSearch::apply($q, ['name'], $searchKey);
                })
                ->pluck('asset_id')
                ->unique()
                ->values();

            $query->where(function ($q) use ($searchKey, $matchingChecklistAssetIds) {
                TranslatableSearch::apply($q, ['serial_number', 'name', 'manufacturer', 'model'], $searchKey);
                if ($matchingChecklistAssetIds->isNotEmpty()) {
                    $q->orWhereIn('id', $matchingChecklistAssetIds);
                }
            });
        }

        if (DB::connection()->getDriverName() === 'mysql') {
            $query->orderByRaw("JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))");
        } else {
            $query->orderBy('serial_number');
        }

        $assets = $query->limit($limit)->get();

        // It sent a Collection where an array was expected, so every answer was a 500.
        return $this->responseData(['data' => $assets->map(function (Asset $asset) {
            return $this->formatAssetDropdownOption($asset);
        })->values()]);
    }

    /**
     * @return array{id:int, serial_number:?string, name:array<string, string>, label:string}
     */
    private function formatAssetDropdownOption(Asset $asset): array
    {
        $nameEn = (string) ($asset->getTranslation('name', 'en', false) ?? '');
        $nameAr = (string) ($asset->getTranslation('name', 'ar', false) ?? '');
        $displayName = $nameEn !== '' ? $nameEn : $nameAr;

        return [
            'id' => $asset->id,
            'serial_number' => $asset->serial_number,
            'name' => $asset->getTranslations('name'),
            'label' => trim(($asset->serial_number ? $asset->serial_number . ' - ' : '') . $displayName),
        ];
    }

    /**
     * Export checklists to CSV (same query-string filters as index). Pagination params are ignored.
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
            $query = $this->checklistsExportQuery($request);
            $result = $this->checklistCsvExport->buildFromQuery($query, $this->planFrequencyRelation());
        } catch (\Throwable $e) {
            return $this->showMessage(PublicErrorMessage::for($e, 'Export failed.'), 500);
        }

        $filename = 'ppm_checklists_' . date('Y-m-d_His') . '.xlsx';

        return response()->download($result['path'], $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Export-Row-Count' => (string) $result['rows'],
        ])->deleteFileAfterSend(true);
    }

    /**
     * Same filters as index list(), without loading the full result set.
     *
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\Checklist>
     */
    private function checklistsExportQuery(Request $request)
    {
        $query = Checklist::query();
        ($this->getChecklistSiteScopeCallback())($query);

        foreach (['category_id', 'asset_id'] as $attribute) {
            $value = $request->input($attribute);
            if ($value !== null && $value !== '') {
                $query->where($attribute, $value);
            }
        }

        if ($request->filled('frequency')) {
            $this->wherePlanFrequency($query, (array) $request->input('frequency'));
        }

        $searchKey = $request->input('search_key');
        if ($searchKey !== null && $searchKey !== '') {
            $query->where(function ($q) use ($searchKey) {
                TranslatableSearch::apply($q, ['name'], $searchKey);
            });
        }

        return $query;
    }

    /**
     * Store a newly created checklist.
     */
    public function store(StoreChecklistRequest $request)
    {
        $data = $request->validated();
        $maintenanceTasks = $data['maintenance_tasks'] ?? [];
        unset($data['maintenance_tasks']);

        // P1-33: a checklist is offered at one or more sites (owner decision 17 Dec).
        if (! isset($data['site_ids'])) {
            $this->setSiteIdForCreate($data);
        }
        $siteIds = $this->checklistService->resolveSites(null, $data);
        unset($data['site_ids']);
        $data['site_id'] = $siteIds[0] ?? null;

        $checklist = $this->checklistService->create($data);
        $checklist = $this->checklistService->syncSites($checklist, $siteIds);

        if (! empty($maintenanceTasks)) {
            $checklist->maintenanceTasks()->createMany($maintenanceTasks);
        }

        return $this->responseResource(
            ChecklistResource::make($checklist->load([
                'category.parent.parent',
                'asset',
                'sites:id,name',
                'maintenanceTasks.taskGroup',
                ...$this->planFrequencyRelation(),
            ])),
            ['message' => 'Checklist created successfully'],
            201
        );
    }

    /**
     * Display the specified checklist.
     */
    public function show(string $checklist)
    {
        $checklist = $this->checklistService->findFirst(['id' => $checklist], null, true);

        if (! $checklist) {
            return $this->showMessage('Checklist not found', 404);
        }

        $this->authorizeSiteAccessFor($checklist);

        $this->checklistService->loadRelations($checklist, [
            'category.parent.parent',
            'asset',
            'sites:id,name',
            'maintenanceTasks.taskGroup',
            ...$this->planFrequencyRelation(),
        ]);

        return ChecklistResource::make($checklist);
    }

    /**
     * Update the specified checklist.
     */
    public function update(UpdateChecklistRequest $request, string $checklist)
    {
        $checklist = $this->checklistService->findFirst(['id' => $checklist], null, true);

        if (! $checklist) {
            return $this->showMessage('Checklist not found', 404);
        }

        $this->authorizeChecklistAccess($checklist, true);

        $data = $request->validated();
        $maintenanceTasks = $data['maintenance_tasks'] ?? null;
        unset($data['maintenance_tasks']);

        $this->checklistService->validateScope($checklist, $data);
        $siteIds = $this->checklistService->resolveSites($checklist, $data);
        unset($data['site_ids']);
        $data['site_id'] = $siteIds[0] ?? null;

        $checklist = $this->checklistService->update($checklist, $data);
        $checklist = $this->checklistService->syncSites($checklist, $siteIds);

        if (is_array($maintenanceTasks)) {
            $this->syncMaintenanceTasksForChecklist($checklist, $maintenanceTasks);
        }

        return $this->responseResource(
            ChecklistResource::make($checklist->load([
                'category.parent.parent',
                'asset',
                'sites:id,name',
                'maintenanceTasks.taskGroup',
                ...$this->planFrequencyRelation(),
            ])),
            ['message' => 'Checklist updated successfully']
        );
    }

    /**
     * Sync maintenance tasks for a checklist:
     * - update existing tasks by id (when id belongs to this checklist)
     * - create tasks without id
     * - remove existing tasks not included in the payload
     *
     * @param  array<int, array<string, mixed>>  $tasks
     */
    private function syncMaintenanceTasksForChecklist(Checklist $checklist, array $tasks): void
    {
        $keepIds = [];

        foreach ($tasks as $taskData) {
            if (! is_array($taskData)) {
                continue;
            }

            $taskId = $taskData['id'] ?? null;
            unset($taskData['id']);

            if ($taskId !== null) {
                $existingTask = $checklist->maintenanceTasks()
                    ->where('id', (int) $taskId)
                    ->first();

                if ($existingTask) {
                    $existingTask->update($taskData);
                    $keepIds[] = (int) $existingTask->id;
                }

                continue;
            }

            $createdTask = $checklist->maintenanceTasks()->create($taskData);
            $keepIds[] = (int) $createdTask->id;
        }

        $checklist->maintenanceTasks()
            ->whereNotIn('id', $keepIds)
            ->delete();
    }

    /**
     * Remove the specified checklist.
     */
    public function destroy(string $checklist)
    {
        $checklist = $this->checklistService->findFirst(['id' => $checklist], null, true);

        if (! $checklist) {
            return $this->showMessage('Checklist not found', 404);
        }

        $this->authorizeChecklistAccess($checklist, true);

        $this->checklistService->delete($checklist);

        return $this->showMessage('Checklist deleted successfully');
    }

    /**
     * Get statistics for checklists (templates) grouped by the frequency of the PPM plans that use
     * them (CLS-06). A checklist used daily and monthly counts in both; one no plan uses, in the total only.
     *
     * GET /api/v1/checklists/stats
     *
     * Cards:
     * - total_templates: total number of checklists
     * - daily_checks: frequency = DAILY
     * - weekly_monthly: frequency in [WEEKLY, MONTHLY]
     * - quarterly_plus: frequency in [QUARTERLY, YEARLY]
     */
    public function stats(Request $request)
    {
        $baseQuery = Checklist::query();
        ($this->getChecklistSiteScopeCallback())($baseQuery);

        $totalTemplates = (clone $baseQuery)->count();
        $countRunBy = fn (array $frequencies): int => $this->wherePlanFrequency(clone $baseQuery, $frequencies)->count();
        $dailyChecks = $countRunBy([FrequencyEnum::DAILY]);
        $weeklyMonthly = $countRunBy([FrequencyEnum::WEEKLY, FrequencyEnum::MONTHLY]);
        $quarterlyPlus = $countRunBy([FrequencyEnum::QUARTERLY, FrequencyEnum::YEARLY]);

        return $this->responseWithData([
            'total_templates' => $totalTemplates,
            'daily_checks' => $dailyChecks,
            'weekly_monthly' => $weeklyMonthly,
            'quarterly_plus' => $quarterlyPlus,
        ]);
    }

    /**
     * CLS-06: the plans a checklist's frequency is read from: the ones at sites the user may see,
     * because a checklist can be offered at another company's site too.
     *
     * @return array<string, \Closure>
     */
    private function planFrequencyRelation(): array
    {
        return ['ppmPlans' => function ($plans): void {
            ($this->getSiteScopeCallback())($plans->getQuery());
            $plans->select(['ppm_plans.id', 'ppm_plans.frequency', 'ppm_plans.hours_interval', 'ppm_plans.calendar_every']);
        }];
    }

    /**
     * @param  Builder<Checklist>  $query
     * @param  array<int, mixed>  $frequencies
     * @return Builder<Checklist>
     */
    private function wherePlanFrequency(Builder $query, array $frequencies): Builder
    {
        return $query->whereHas('ppmPlans', function (Builder $plans) use ($frequencies): void {
            ($this->getSiteScopeCallback())($plans);
            $plans->runningAtTheirFrequency()->whereIn('ppm_plans.frequency', $frequencies);
        });
    }
}
