<?php

namespace App\Http\Controllers\Dashboard\WorkPermits;

use App\Enums\ExportBatchType;
use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Exports\WorkPermitDataExport;
use App\Exports\WorkPermitTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\WorkPermits\AttachAssetsRequest;
use App\Http\Requests\Dashboard\WorkPermits\ImportWorkPermitsRequest;
use App\Http\Requests\Dashboard\WorkPermits\StoreWorkPermitRequest;
use App\Http\Requests\Dashboard\WorkPermits\UpdateWorkPermitRequest;
use App\Http\Resources\Dashboard\WorkPermitResource;
use App\Models\Asset;
use App\Models\WorkPermit;
use App\Models\WorkPermitTask;
use App\Services\QueuedImportService;
use App\Services\WorkPermitService;
use App\Support\QueuedListExport;
use App\Support\TranslatableSearch;
use App\Support\WritesListExport;
use App\Traits\HandlesSiteScoping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WorkPermitController extends Controller implements WritesListExport
{
    use HandlesSiteScoping;

    /**
     * Work permit controller constructor.
     *
     * @param  \App\Services\WorkPermitService $workPermitService
     * @param  \App\Exports\WorkPermitTemplateExport $workPermitTemplateExport
     */
    public function __construct(
        private WorkPermitService $workPermitService,
        private WorkPermitTemplateExport $workPermitTemplateExport,
        private WorkPermitDataExport $workPermitDataExport,
        private QueuedImportService $queuedImportService
    ) {
        $this->middleware('permission:'.PermissionEnum::WORK_PERMITS_VIEW_LIST)->only(['index', 'stats', 'export']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMITS_EXPORT)->only('export');
        $this->middleware('permission:'.PermissionEnum::WORK_PERMITS_VIEW_DETAILS)->only(['show']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMITS_CREATE)->only(['store']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMITS_EDIT)->only(['update']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMITS_DELETE)->only(['destroy']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMITS_IMPORT_BULK)->only(['downloadTemplate', 'import']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMITS_ATTACH_ASSETS)->only(['attachAssets']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMITS_DETACH_ASSETS)->only(['detachAssets']);
        $this->middleware('permission:'.PermissionEnum::WORK_PERMITS_SYNC_ASSETS)->only(['syncAssets']);
    }

    /**
     * Download Excel template for work permits import.
     */
    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $path = $this->workPermitTemplateExport->build($this->siteIdForTemplate($request));
        $filename = 'work_permits_template_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Import work permits from uploaded Excel template.
     * Pass site_id in form (defaults to current site).
     */
    public function import(ImportWorkPermitsRequest $request)
    {
        $user = $request->user();
        $siteId = $this->resolveAuthorizedSiteId($request->validated('site_id'));

        if ($siteId === null) {
            return $this->showMessage('site_id is required when it cannot be derived from your current site.', 422);
        }

        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::WORK_PERMITS,
            ['site_id' => (int) $siteId],
            (int) $user->id
        );

        return $this->responseData(
            $this->queuedImportService->toAcceptedPayload($batch),
            202
        );
    }

    /**
     * Display a listing of work permits.
     * Each row includes site_id and site_name for the table column.
     * Filter by site: ?site_id=12
     * Super admin sees every site unless site_id is set. Other roles may filter only to a site they can access.
     */
    public function index()
    {
        $workPermits = $this->workPermitService->list(
            withRelations: ['site', 'assetCategory', 'assets', 'tasks'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->getSiteScopeCallback()
        );

        return WorkPermitResource::collection($workPermits);
    }

    /**
     * Export work permits to Excel (same query-string filters as index). Pagination params are ignored.
     */
    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        // P1-39 (PERF-09): ?async=1 builds the file on the exports queue; poll the returned status_url.
        if (QueuedListExport::wanted($request)) {
            return QueuedListExport::queue($request, ExportBatchType::WORK_PERMITS);
        }

        $export = $this->writeExportFile($request);

        return response()->download($export['path'], $export['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @return array{path: string, rows: int, filename: string}
     */
    public function writeExportFile(Request $request): array
    {
        $request->query->remove('page');
        $request->query->remove('per_page');

        $workPermits = $this->workPermitService->list(
            withRelations: ['site', 'assets', 'tasks', 'createdBy'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->getSiteScopeCallback(),
            paginate: false
        );

        $path = $this->workPermitDataExport->build($workPermits);

        return [
            'path' => $path,
            'rows' => $this->workPermitDataExport->rowsWritten,
            'filename' => 'work_permits_export_' . date('Y-m-d') . '.xlsx',
        ];
    }

    /**
     * Store a newly created work permit. Non-admin: site_id from current_site_id.
     */
    public function store(StoreWorkPermitRequest $request)
    {
        $data = $request->validated();
        $this->setSiteIdForCreate($data);

        if (empty($data['site_id'])) {
            return $this->showMessage('site_id is required when it cannot be derived from your current site.', 422);
        }

        $workPermit = $this->workPermitService->create($data);

        return $this->responseResource(
            WorkPermitResource::make($workPermit),
            ['message' => 'Work permit created successfully'],
            201
        );
    }

    /**
     * Display the specified work permit.
     */
    public function show(string $id)
    {
        $workPermit = $this->workPermitService->findFirst(['id' => $id], null, true);

        if (! $workPermit) {
            return $this->showMessage('Work permit not found', 404);
        }

        $this->authorizeSiteAccessFor($workPermit);

        $this->workPermitService->loadRelations($workPermit, [
            'site',
            'assetCategory',
            'assets',
            'assets.category',
            'assets.site',
            'tasks',
            'createdBy',
        ]);

        // Linked PPMs = distinct PPM plans on assets attached to this work permit.
        $workPermit->setRelation('linkedPpmPlans', $workPermit->linkedPpmPlansQuery()->get());

        return WorkPermitResource::make($workPermit);
    }

    /**
     * Update the specified work permit.
     */
    public function update(UpdateWorkPermitRequest $request, string $id)
    {
        $workPermit = $this->workPermitService->findFirst(['id' => $id], null, true);

        if (! $workPermit) {
            return $this->showMessage('Work permit not found', 404);
        }

        $this->authorizeSiteAccessFor($workPermit);

        $data = $request->validated();
        if (! $request->user()->isSuperAdminOrCompanyAdmin()) {
            unset($data['site_id']);
        }
        $this->authorizeDestinationSite($data);

        $workPermit = $this->workPermitService->update($workPermit, $data);

        return $this->responseResource(
            WorkPermitResource::make($workPermit),
            ['message' => 'Work permit updated successfully']
        );
    }

    /**
     * Remove the specified work permit.
     */
    public function destroy(string $id)
    {
        $workPermit = $this->workPermitService->findFirst(['id' => $id], null, true);

        if (! $workPermit) {
            return $this->showMessage('Work permit not found', 404);
        }

        $this->authorizeSiteAccessFor($workPermit);

        $this->workPermitService->delete($workPermit);

        return $this->showMessage('Work permit deleted successfully');
    }

    /**
     * Attach assets to a work permit.
     * Each asset will be added as a separate record in the pivot table.
     */
    public function attachAssets(AttachAssetsRequest $request, string $id)
    {
        $workPermit = $this->workPermitService->findFirst(['id' => $id], null, true);

        if (! $workPermit) {
            return $this->showMessage('Work permit not found', 404);
        }

        $this->authorizeSiteAccessFor($workPermit);

        $assetIds = $request->validated()['asset_ids'];
        if ($error = $this->assertAssetsBelongToWorkPermitSite($workPermit, $assetIds)) {
            return $error;
        }

        // Adds without removing. One that is already linked stays linked; attach() failed on it.
        $workPermit->assets()->syncWithoutDetaching($assetIds);

        // Reload the work permit with assets
        $workPermit->load(['site', 'assets']);

        return $this->responseResource(
            WorkPermitResource::make($workPermit),
            ['message' => 'Assets attached to work permit successfully']
        );
    }

    /**
     * Detach assets from a work permit.
     */
    public function detachAssets(string $id, string $assetId)
    {
        $workPermit = $this->workPermitService->findFirst(['id' => $id], null, true);

        if (! $workPermit) {
            return $this->showMessage('Work permit not found', 404);
        }

        $this->authorizeSiteAccessFor($workPermit);

        $workPermit->assets()->detach($assetId);

        $workPermit->load(['site', 'assets']);

        return $this->responseResource(
            WorkPermitResource::make($workPermit),
            ['message' => 'Asset detached from work permit successfully']
        );
    }

    /**
     * Sync assets for a work permit (replace all existing with new ones).
     */
    public function syncAssets(AttachAssetsRequest $request, string $id)
    {
        $workPermit = $this->workPermitService->findFirst(['id' => $id], null, true);

        if (! $workPermit) {
            return $this->showMessage('Work permit not found', 404);
        }

        $this->authorizeSiteAccessFor($workPermit);

        $assetIds = $request->validated()['asset_ids'];
        if ($error = $this->assertAssetsBelongToWorkPermitSite($workPermit, $assetIds)) {
            return $error;
        }

        // Sync assets (will replace all existing with new ones)
        $workPermit->assets()->sync($assetIds);

        $workPermit->load(['site', 'assets']);

        return $this->responseResource(
            WorkPermitResource::make($workPermit),
            ['message' => 'Assets synced for work permit successfully']
        );
    }

    /**
     * Get work permit statistics for dashboard cards.
     *
     * Query params (optional) — `?key=value`:
     * - site_id
     * - category
     * - work_type
     * - mandatory (0|1)
     * - search_key (searches checklist_number, name, description)
     */
    public function stats(Request $request)
    {
        $category = $request->input('category');
        $workType = $request->input('work_type');
        $mandatory = $request->input('mandatory');
        $searchKey = $request->input('search_key');

        $baseQuery = WorkPermit::query();
        ($this->getSiteScopeCallback())($baseQuery);

        if ($category !== null && $category !== '') {
            $baseQuery->where('category', $category);
        }

        if ($workType !== null && $workType !== '') {
            $baseQuery->where('work_type', $workType);
        }

        if ($mandatory !== null && $mandatory !== '') {
            $baseQuery->where('mandatory', (bool) $mandatory);
        }

        if ($searchKey !== null && $searchKey !== '') {
            $term = trim((string) $searchKey);
            if ($term !== '') {
                $baseQuery->where(function ($q) use ($term) {
                    TranslatableSearch::whereLike($q, 'checklist_number', $term);
                    TranslatableSearch::whereLike($q, 'description', $term, 'or');
                    TranslatableSearch::apply($q, ['name'], $term, 'or');
                });
            }
        }

        $filteredIds = (clone $baseQuery)->select('id');

        $totalChecklists = (clone $baseQuery)->count();
        $mandatoryCount = (clone $baseQuery)->where('mandatory', true)->count();

        $totalTasks = WorkPermitTask::query()
            ->whereIn('work_permit_id', $filteredIds)
            ->count();
        $requiredTasks = WorkPermitTask::query()
            ->whereIn('work_permit_id', $filteredIds)
            ->where('required', true)
            ->count();

        // Linked assets statistics (pivot)
        $linkedAssetLinks = DB::table('asset_work_permit')
            ->whereIn('work_permit_id', $filteredIds)
            ->count();
        $linkedAssets = DB::table('asset_work_permit')
            ->whereIn('work_permit_id', $filteredIds)
            ->distinct('asset_id')
            ->count('asset_id');

        $byCategory = (clone $baseQuery)
            ->select('category', DB::raw('COUNT(*) as total'))
            ->groupBy('category')
            ->pluck('total', 'category')
            ->toArray();

        return $this->responseWithData([
            'total_checklists' => $totalChecklists,
            'mandatory' => $mandatoryCount,
            'total_tasks' => $totalTasks,
            'required_tasks' => $requiredTasks,
            'linked_assets' => $linkedAssets,
            'linked_asset_links' => $linkedAssetLinks,
            'by_category' => $byCategory,
        ]);
    }

    /**
     * @param  array<int, int>  $assetIds
     * @return \Illuminate\Http\JsonResponse|null
     */
    private function assertAssetsBelongToWorkPermitSite(WorkPermit $workPermit, array $assetIds)
    {
        if ($workPermit->site_id === null || $assetIds === []) {
            return null;
        }

        $mismatched = Asset::query()
            ->whereIn('id', $assetIds)
            ->where(function ($q) use ($workPermit) {
                $q->whereNull('site_id')
                    ->orWhere('site_id', '!=', (int) $workPermit->site_id);
            })
            ->exists();

        if ($mismatched) {
            return $this->showMessage('All assets must belong to the work permit site.', 422);
        }

        return null;
    }
}
