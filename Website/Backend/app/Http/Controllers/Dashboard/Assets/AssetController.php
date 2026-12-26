<?php

namespace App\Http\Controllers\Dashboard\Assets;

use App\Enums\AssetStatusEnum;
use App\Enums\ExportBatchType;
use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Exports\AssetDataExport;
use App\Exports\AssetTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Assets\ImportAssetsRequest;
use App\Http\Requests\Dashboard\Assets\ScanAssetQrRequest;
use App\Http\Requests\Dashboard\Assets\StoreAssetRequest;
use App\Http\Requests\Dashboard\Assets\UpdateAssetRequest;
use App\Http\Resources\Dashboard\AssetRelatedPpmPlanResource;
use App\Http\Resources\Dashboard\AssetResource;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Site;
use App\Models\WorkOrder;
use App\Services\AssetMediaService;
use App\Services\AssetService;
use App\Services\Industrial\AssetMaintenanceState;
use App\Services\Industrial\IndustrialAssetGuard;
use App\Services\MediaService;
use App\Services\QueuedImportService;
use App\Support\AssetCategoryHierarchy;
use App\Support\QueuedListExport;
use App\Support\TranslatableSearch;
use App\Support\WritesListExport;
use App\Traits\HandlesSiteScoping;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AssetController extends Controller implements WritesListExport
{
    use HandlesSiteScoping;

    /**
     * V7 / CAFM Industrial (S1): relations the resource needs for the line, the parent and the machine.
     */
    private const INDUSTRIAL_RELATIONS = ['productionLine', 'parent.productionLine', 'parent.parent.productionLine'];

    /**
     * Asset controller constructor.
     *
     * @param  \App\Services\AssetService $assetService
     * @param  \App\Exports\AssetTemplateExport $assetTemplateExport
     * @param  \App\Services\AssetMediaService $assetMediaService
     */
    public function __construct(
        private AssetService $assetService,
        private AssetTemplateExport $assetTemplateExport,
        private AssetDataExport $assetDataExport,
        private AssetMediaService $assetMediaService,
        private QueuedImportService $queuedImportService
    ) {
        $this->middleware('current.site')->only(['index', 'store', 'stats', 'export', 'import']);
        $this->middleware('permission:'.PermissionEnum::ASSETS_VIEW_LIST)->only(['index', 'stats']);
        $this->middleware('permission:'.PermissionEnum::ASSETS_VIEW_DETAILS)->only(['show', 'relatedPpmPlans', 'downloadQrCode']);
        $this->middleware('permission:'.PermissionEnum::ASSETS_REGISTER)->only(['store']);
        $this->middleware('permission:'.PermissionEnum::ASSETS_EDIT)->only(['update']);
        $this->middleware('permission:'.PermissionEnum::ASSETS_DELETE)->only(['destroy']);
        $this->middleware('permission:'.PermissionEnum::ASSETS_IMPORT_BULK)->only(['downloadTemplate', 'import']);
        $this->middleware('permission:'.PermissionEnum::ASSETS_EXPORT)->only(['export']);
        $this->middleware('permission:'.PermissionEnum::ASSETS_SCAN_QR)->only(['scanQr']);
    }

    /**
     * Display a listing of assets. Site-scoped: non-admin sees current site only; admin optional site_id or company_id.
     */
    public function index(Request $request)
    {
        $assets = $this->assetService->list(
            withRelations: ['site', 'category.parent.parent', 'media', 'media.uploader', ...self::INDUSTRIAL_RELATIONS],
            orderBy: 'created_at',
            orderType: 'desc',
            enableDefaultSort: true,
            callback: $this->assetsIndexScopeCallback($request),
        );

        return AssetResource::collection($assets);
    }

    /**
     * Export assets to Excel using the same filters as index (query string: site_id, company_id, category_id,
     * sub_category_id, type_id, status, search_key, etc.). Pagination params are ignored so all matching rows export.
     */
    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        // P1-39 (PERF-09): ?async=1 builds the file on the exports queue; poll the returned status_url.
        if (QueuedListExport::wanted($request)) {
            return QueuedListExport::queue($request, ExportBatchType::ASSETS);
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

        $assets = $this->assetService->list(
            withRelations: ['site.company', 'category.parent.parent'],
            orderBy: 'created_at',
            orderType: 'desc',
            enableDefaultSort: true,
            callback: $this->assetsIndexScopeCallback($request),
            paginate: false
        );

        $path = $this->assetDataExport->build($assets);

        return [
            'path' => $path,
            'rows' => $this->assetDataExport->rowsWritten,
            'filename' => 'assets_export_' . date('Y-m-d') . '.xlsx',
        ];
    }

    /**
     * Same scope as asset index: site scoping + optional company / category hierarchy filters.
     */
    private function assetsIndexScopeCallback(Request $request): callable
    {
        $companyId = $request->input('company_id');
        $categoryIds = $this->resolveCategoryFilterIdsFromRequest($request);

        $extra = function ($query) use ($request, $companyId, $categoryIds) {
            if ($companyId) {
                $query->whereHas('site', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId);
                });
            }

            if (! empty($categoryIds)) {
                $query->whereIn('category_id', $categoryIds);
            }

            $this->applyAssetStatusFilter($request, $query);
            $this->applyLastMaintenanceFilter($request, $query);

            // V7 / CAFM Industrial (S1): ?production_line_id= (asset_domain, industrial_level, parent_id are model filters)
            app(IndustrialAssetGuard::class)->applyListFilters($request, $query);
        };

        return $this->mergeWithSiteScopeCallback($extra);
    }

    /**
     * @return array<int>
     */
    private function resolveCategoryFilterIdsFromRequest(Request $request): array
    {
        $categoryIds = [];

        $categoryId = $request->input('category_id');
        if ($categoryId) {
            $category = AssetCategory::find($categoryId);
            if ($category) {
                $categoryIds = array_merge($categoryIds, $this->getCategoryWithDescendants((int) $categoryId));
            }
        }

        $subCategoryId = $request->input('sub_category_id');
        if ($subCategoryId) {
            $subCategory = AssetCategory::find($subCategoryId);
            if ($subCategory) {
                $categoryIds = array_merge($categoryIds, $this->getCategoryWithDescendants((int) $subCategoryId));
            }
        }

        $typeId = $request->input('type_id');
        if ($typeId) {
            $type = AssetCategory::find($typeId);
            if ($type) {
                $categoryIds[] = (int) $typeId;
            }
        }

        return array_values(array_unique($categoryIds));
    }

    /**
     * Get category ID and all its descendant category IDs (P1-33: loop-safe).
     *
     * @return array<int>
     */
    private function getCategoryWithDescendants(int $categoryId): array
    {
        return AssetCategoryHierarchy::categoryIdsWithDescendants($categoryId);
    }

    /**
     * Map request category hierarchy onto a single category_id for storage.
     * Priority: type (leaf) > sub_category > category.
     */
    private function resolveAssetCategoryIdFromRequest(array &$data): void
    {
        if (filled($data['type_id'] ?? null)) {
            $data['category_id'] = $data['type_id'];
        } elseif (filled($data['sub_category_id'] ?? null)) {
            $data['category_id'] = $data['sub_category_id'];
        }

        unset($data['type_id'], $data['sub_category_id']);
    }

    /**
     * Store a newly created asset. Non-admin: site_id from current_site_id.
     */
    public function store(StoreAssetRequest $request)
    {
        $data = $request->validated();
        $mediaItems = $data['media'] ?? null;
        unset($data['media']);

        $this->resolveAssetCategoryIdFromRequest($data);

        $this->setSiteIdForCreate($data);

        // V7 / CAFM Industrial (S1): facility by default; industrial structure checked against the site.
        app(IndustrialAssetGuard::class)->prepare($data);
        // V7 / CAFM Industrial (S2): Under Maintenance comes from work orders only.
        app(AssetMaintenanceState::class)->guardManualFields($data);

        // P1-25 (BE-04): the asset and its photos are saved together; a bad photo leaves no asset behind.
        $asset = DB::transaction(function () use ($data, $mediaItems) {
            $asset = $this->assetService->create($data);

            if (is_array($mediaItems) && ! empty($mediaItems)) {
                foreach ($mediaItems as $item) {
                    $payload = $item;
                    $payload['asset_id'] = $asset->id;
                    $payload['uploaded_by'] = Auth::id();
                    $payload['uploaded_at'] = $payload['uploaded_at'] ?? now();

                    $this->assetMediaService->create($payload);
                }
            }

            return $asset;
        });

        if (is_array($mediaItems) && ! empty($mediaItems)) {
            $asset->loadMissing(['media', 'media.uploader']);
        }

        return $this->responseResource(
            AssetResource::make($asset),
            ['message' => 'Asset created successfully'],
            201
        );
    }

    /**
     * Display the specified asset.
     */
    public function show(string $id)
    {
        $asset = $this->assetService->findFirst(['id' => $id], null, true);

        if (! $asset) {
            return $this->showMessage('Asset not found', 404);
        }

        $this->authorizeSiteAccessFor($asset);

        $this->assetService->loadRelations($asset, [
            'site.company',
            'category.parent.parent',
            'media',
            'media.uploader',
            'ppmPlans',
            'ppmPlans.checklists',
            'ppmPlans.checklists.category.parent.parent',
            'ppmPlans.checklists.maintenanceTasks',
            'workPermits',
            'workPermits.tasks',
            ...self::INDUSTRIAL_RELATIONS,
            'children' => fn ($q) => $q->orderBy('industrial_level')->orderBy('id'),
            'recentMaintenanceWorkOrders' => fn ($q) => $q->limit(10)->with(['assignment.assignedToUser', 'ppmPlan', 'assignedTo']),
            'maintenanceLogWorkOrders' => fn ($q) => $q
                ->limit(100)
                ->with([
                    'assignedTo',
                    'assignment.assignedToUser',
                    'ppmPlan',
                    'workOrderSpareParts',
                ]),
        ]);

        $workOrdersBase = WorkOrder::query()->departmentVisibleTo()->where('asset_id', $asset->id);

        $totalMaintenanceEvents = (clone $workOrdersBase)->count();

        $avgResponseMinutes = (clone $workOrdersBase)
            ->whereNotNull('responded_at')
            ->whereNotNull('created_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, responded_at)) as avg_minutes')
            ->value('avg_minutes');
        $avgResponseHours = $avgResponseMinutes !== null
            ? round(((float) $avgResponseMinutes) / 60, 1)
            : 0.0;

        $lastIssueAt = (clone $workOrdersBase)->max('created_at');
        $daysSinceLastIssue = $lastIssueAt
            ? (int) now()->diffInDays(\Carbon\Carbon::parse($lastIssueAt), true)
            : null;

        $asset->setAttribute('total_maintenance_events', (int) $totalMaintenanceEvents);
        $asset->setAttribute('avg_response_time_hours', (float) $avgResponseHours);
        $asset->setAttribute('avg_response_time', rtrim(rtrim(number_format($avgResponseHours, 1, '.', ''), '0'), '.') . 'h');
        $asset->setAttribute('days_since_last_issue', $daysSinceLastIssue);

        return AssetResource::make($asset);
    }

    /**
     * PPM plans associated with this asset (asset_ppm_plan).
     * GET /api/v1/assets/{asset}/ppm-plans
     */
    public function relatedPpmPlans(Asset $asset): JsonResponse
    {
        $this->authorizeSiteAccessFor($asset);

        $plans = $asset->ppmPlans()
            ->orderBy('next_due')
            ->orderBy('id')
            ->get();

        return $this->responseResource(
            AssetRelatedPpmPlanResource::collection($plans),
            ['message' => 'Related PPM plans retrieved successfully']
        );
    }

    /**
     * Download the asset QR code as a PNG file.
     * GET /api/v1/assets/{asset}/qr-code
     */
    public function downloadQrCode(Asset $asset): BinaryFileResponse
    {
        $this->authorizeSiteAccessFor($asset);

        try {
            $path = $this->assetService->resolveQrCodeDownloadPath($asset);
        } catch (\RuntimeException) {
            abort(503, 'QR code could not be generated. Please try again later.');
        }

        return response()->download(
            $path,
            $this->assetService->qrCodeDownloadFilename($asset),
            ['Content-Type' => 'image/png']
        );
    }

    /**
     * Update the specified asset.
     */
    public function update(UpdateAssetRequest $request, string $id)
    {
        $asset = $this->assetService->findFirst(['id' => $id], null, true);

        if (! $asset) {
            return $this->showMessage('Asset not found', 404);
        }

        $this->authorizeSiteAccessFor($asset);

        $data = $request->validated();
        $mediaItems = $data['media'] ?? null;
        $removedMediaIds = array_values(array_unique(array_map('intval', $data['removed_media_ids'] ?? [])));
        unset($data['media'], $data['removed_media_ids']);
        if (! request()->user()->isSuperAdminOrCompanyAdmin()) {
            unset($data['site_id']);
        }
        $this->authorizeDestinationSite($data);

        $this->resolveAssetCategoryIdFromRequest($data);

        // V7 / CAFM Industrial (S1)
        app(IndustrialAssetGuard::class)->prepare($data, $asset);
        // V7 / CAFM Industrial (S2): status and dates that work orders decide.
        app(AssetMaintenanceState::class)->guardManualFields($data, $asset);

        $asset = $this->assetService->update($asset, $data);

        // FRM-05: photos removed in the form are deleted; photos sent back are not duplicated.
        if ($removedMediaIds !== []) {
            $asset->media()->whereKey($removedMediaIds)->get()->each->delete();
        }

        if (is_array($mediaItems) && ! empty($mediaItems)) {
            $existing = $asset->media()->pluck('file_url')->all();
            foreach ($mediaItems as $item) {
                $incoming = (string) ($item['file_url'] ?? '');
                if (collect($existing)->contains(fn ($stored) => MediaService::isSameFile($incoming, $stored))) {
                    continue;
                }

                $payload = $item;
                $payload['asset_id'] = $asset->id;
                $payload['uploaded_by'] = Auth::id();
                $payload['uploaded_at'] = $payload['uploaded_at'] ?? now();

                $existing[] = $this->assetMediaService->create($payload)->file_url;
            }
        }

        $asset->load(['media', 'media.uploader']);

        return $this->responseResource(
            AssetResource::make($asset),
            ['message' => 'Asset updated successfully']
        );
    }

    /**
     * Remove the specified asset.
     */
    public function destroy(string $id)
    {
        $asset = $this->assetService->findFirst(['id' => $id], null, true);

        if (! $asset) {
            return $this->showMessage('Asset not found', 404);
        }

        $this->authorizeSiteAccessFor($asset);

        // V7 / CAFM Industrial (S1): a machine or unit with children stays.
        app(IndustrialAssetGuard::class)->assertCanDelete($asset);

        $this->assetService->delete($asset);

        return $this->showMessage('Asset deleted successfully');
    }

    /**
     * Download Excel template for filling asset data.
     * Template includes data validation (dropdown) for category and status.
     *
     * Optional query params to pre-generate serial numbers:
     * - site_code: string site code, e.g. \"ICA\"
     * - quantity: integer number of rows to generate
     * - site_id: the site the assets are for (defaults to the current site); the category list
     *   holds only what that site uses (CC-27)
     *
     * Generated format:
     * - if site_code is provided: SITECODE-YEAR-SEQ (e.g. ICA-2026-001)
     * - if site_code is missing: CURRENT-SITE-NAME-YEAR-SEQ, auto-generated for 100 rows
     */
    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $user = $request->user();

        // Prefer current_site_id (project convention). Fallback to membership-based currentSite.
        $currentSite = null;
        if ($user?->current_site_id) {
            $currentSite = Site::find($user->current_site_id);
        } elseif ($user) {
            $currentSite = $user->currentSite()->first();
        }

        $currentSiteName = $currentSite?->getTranslation('name', 'en', false)
            ?? $currentSite?->getTranslation('name', 'ar', false)
            ?? null;

        $options = [
            'site_code' => $request->query('site_code'),
            'site_name' => $currentSiteName,
            'quantity' => $request->query('quantity') !== null ? (int) $request->query('quantity') : null,
            'site_id' => $this->siteIdForTemplate($request),
        ];

        $path = $this->assetTemplateExport->build($options);
        $filename = 'assets_template_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Upload filled asset template (Excel) and create assets.
     * Optional: site_id to assign all imported assets to a site. Non-admin: uses current_site_id when site_id not provided.
     */
    public function import(ImportAssetsRequest $request)
    {
        $user = $request->user();

        $siteId = $this->resolveAuthorizedSiteId($request->validated('site_id'));

        $options = array_filter(['site_id' => $siteId]);

        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::ASSETS,
            $options,
            (int) $user->id
        );

        return $this->responseData(
            $this->queuedImportService->toAcceptedPayload($batch),
            202
        );
    }

    /**
     * Get asset status counters for dashboard cards.
     *
     * Uses the same site/company/category/search scope as index/export, but does NOT apply
     * the status filter — cards must show the full status breakdown for the current filters.
     */
    public function stats(Request $request)
    {
        $companyId = $request->input('company_id');
        $searchKey = $request->input('search_key');
        $categoryIds = $this->resolveCategoryFilterIdsFromRequest($request);

        $baseQuery = Asset::query();

        // Same site scoping as asset index (super admin / company admin / multi-site users).
        ($this->getSiteScopeCallback())($baseQuery);

        if ($companyId) {
            $baseQuery->whereHas('site', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            });
        }

        if (! empty($categoryIds)) {
            $baseQuery->whereIn('category_id', $categoryIds);
        }

        if ($searchKey) {
            $baseQuery->where(function ($query) use ($searchKey) {
                TranslatableSearch::apply($query, ['serial_number', 'name', 'manufacturer', 'model'], $searchKey);
            });
        }

        // Clone base query for each counter so all use the same filters
        $total = (clone $baseQuery)->count();
        $operational = (clone $baseQuery)->where('status', AssetStatusEnum::OPERATIONAL)->count();
        $underMaintenance = (clone $baseQuery)->where('status', AssetStatusEnum::UNDER_MAINTENANCE)->count();
        $critical = (clone $baseQuery)->where('status', AssetStatusEnum::CRITICAL)->count();
        $offline = (clone $baseQuery)->where('status', AssetStatusEnum::OFFLINE)->count();

        return $this->responseWithData([
            'total' => $total,
            'operational' => $operational,
            'under_maintenance' => $underMaintenance,
            'critical' => $critical,
            'offline' => $offline,
        ]);
    }

    /**
     * Asset status filter supports normal numeric statuses and a virtual "active" value.
     *
     * When status=active, return all assets that are not offline and not under maintenance.
     * Invalid values (e.g. "all", 0, empty) are ignored so list/stats are not zeroed out.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Asset>  $query
     */
    private function applyAssetStatusFilter(Request $request, $query): void
    {
        if (! $request->filled('status')) {
            return;
        }

        $status = $request->input('status');

        if (is_string($status) && strtolower(trim($status)) === 'active') {
            $query->whereNotIn('status', [
                AssetStatusEnum::OFFLINE,
                AssetStatusEnum::UNDER_MAINTENANCE,
            ]);

            return;
        }

        if (! in_array((int) $status, AssetStatusEnum::all(), true)) {
            return;
        }

        $query->where('status', (int) $status);
    }

    /**
     * Optional Last Maintenance filters:
     * - last_maintenance_date / last_maintenance: exact date (YYYY-MM-DD)
     * - last_maintenance_from / last_maintenance_to: date range
     * Also searchable via ?search_key=2026-10-01 (Asset::$searchable).
     */
    private function applyLastMaintenanceFilter(Request $request, $query): void
    {
        if ($request->filled('last_maintenance_from')) {
            $query->whereDate('last_maintenance_date', '>=', $request->input('last_maintenance_from'));
        }

        if ($request->filled('last_maintenance_to')) {
            $query->whereDate('last_maintenance_date', '<=', $request->input('last_maintenance_to'));
        }

        if ($request->filled('last_maintenance') && ! $request->filled('last_maintenance_date')) {
            $query->whereDate('last_maintenance_date', $request->input('last_maintenance'));
        }
    }

    /**
     * Technician scan QR: returns structured asset scan result matching the mobile UI.
     *
     * Response shape:
     *   asset_info          – id, asset_id (serial_number), type (leaf category), location, status, status_label
     *   maintenance_schedule
     *     last_maintenance  – date + description from last completed PPM work order
     *     next_maintenance  – date + description from next upcoming PPM work order (null if none)
     *   open_work_order     – { id, work_order_type } for the matched PPM work order, or null
     *   has_open_work_order – true only when an open work order is assigned to the scanning user
     */
    public function scanQr(ScanAssetQrRequest $request)
    {
        try {
            $result = $this->assetService->scanQrForTechnician(
                $request->user(),
                $request->validated()
            );

            // Site access check stays here to keep middleware/authorization consistent
            $this->authorizeSiteAccessFor($result['asset']);

            $this->assetService->loadRelations($result['asset'], [
                'site',
                'category.parent.parent',
            ]);

            $asset = $result['asset'];

            // --- Asset info section ---
            $leafCategory = $this->resolveLeafCategory($asset);
            $assetInfo = [
                'id' => $asset->id,
                'asset_id' => $asset->serial_number,
                'type' => $leafCategory ? ($leafCategory->getTranslation('name', 'en', false) ?? $leafCategory->getTranslation('name', 'ar', false)) : null,
                'location' => $asset->location_details,
                'status' => $asset->status,
                'status_label' => AssetStatusEnum::labels()[$asset->status] ?? null,
            ];

            // --- Maintenance schedule section ---
            // V7 / CAFM Industrial (S2, owner's Q2): the same rule as the asset's stored dates.
            // Next maintenance includes an overdue open PPM, so it shows instead of hiding.
            $maintenanceState = app(AssetMaintenanceState::class);
            $lastPpmWo = $maintenanceState->lastCompletedPpm($asset);
            $nextPpmWo = $maintenanceState->nextOpenPpm($asset);

            // Prefer work-order derived dates; fall back to the asset's static columns.
            $lastDate = $lastPpmWo?->completed_at ?? $asset->last_maintenance_date;
            $nextDate = $nextPpmWo?->ppm_due_date ?? $asset->next_maintenance_date;

            $lastMaintenance = null;
            if ($lastDate) {
                $lastMaintenance = [
                    'date' => $lastDate->format('F j, Y'),
                    'date_raw' => $lastDate->toDateString(),
                    'description' => $lastPpmWo
                        ? ($lastPpmWo->ppmPlan?->name ?? $lastPpmWo->description ?? null)
                        : null,
                ];
            }

            $nextMaintenance = null;
            if ($nextDate) {
                $nextMaintenance = [
                    'date' => $nextDate->format('F j, Y'),
                    'date_raw' => $nextDate->toDateString(),
                    'description' => $nextPpmWo
                        ? ($nextPpmWo->ppmPlan?->name ?? $nextPpmWo->description ?? 'Scheduled PPM service')
                        : 'Scheduled PPM service',
                ];
            }

            // --- Open work order ---
            $openWoPayload = null;
            if ($result['work_order']) {
                $wo = $result['work_order'];
                $openWoPayload = [
                    'id' => $wo->id,
                    'wo_number' => $wo->wo_number,
                    'work_order_type' => $wo->work_order_type,
                    'status' => $wo->status,
                ];
            }

            // Only true when the scanning user has an open work order on this asset
            $hasOpenWorkOrder = $openWoPayload !== null;

            $message = match (true) {
                $openWoPayload !== null => 'QR scanned successfully',
                $hasOpenWorkOrder => 'There is an open work order on this asset but it is not assigned to you.',
                default => 'No open work order on this asset.',
            };

            return $this->responseData([
                'success' => true,
                'near' => $result['near'],
                'message' => $message,
                'asset_info' => $assetInfo,
                'maintenance_schedule' => [
                    'last_maintenance' => $lastMaintenance,
                    'next_maintenance' => $nextMaintenance,
                ],
                'open_work_order' => $openWoPayload,
                'has_open_work_order' => $hasOpenWorkOrder,
            ], 200);
        } catch (ValidationException $e) {
            $msg = $e->getMessage();
            $errors = $e->errors();
            if (isset($errors['message'][0]) && is_string($errors['message'][0])) {
                $msg = $errors['message'][0];
            } elseif (! empty($errors)) {
                $first = collect($errors)->flatten()->first();
                if (is_string($first) && $first !== '') {
                    $msg = $first;
                }
            }

            Log::warning('Asset QR scan validation failed.', [
                'user_id' => request()->user()?->id,
                'asset_id_payload' => request()->input('asset_id'),
                // P1-37 (BE-23): whether a location came with the scan, never the location itself.
                'has_location' => request()->filled('latitude') && request()->filled('longitude'),
                'exception' => $e::class,
                'message' => $msg,
                'errors' => $errors,
            ]);

            return $this->responseData([
                'success' => false,
                'near' => false,
                'message' => $msg,
                'asset_info' => null,
                'maintenance_schedule' => null,
                'open_work_order' => null,
                'has_open_work_order' => false,
            ], 200);
        } catch (AuthorizationException $e) {
            Log::warning('Asset QR scan authorization failed.', [
                'user_id' => request()->user()?->id,
                'asset_id_payload' => request()->input('asset_id'),
                // P1-37 (BE-23): whether a location came with the scan, never the location itself.
                'has_location' => request()->filled('latitude') && request()->filled('longitude'),
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return $this->responseData([
                'success' => false,
                'near' => false,
                'message' => 'You are not authorized to access this asset.',
                'asset_info' => null,
                'maintenance_schedule' => null,
                'open_work_order' => null,
                'has_open_work_order' => false,
            ], 200);
        } catch (HttpException $e) {
            Log::warning('Asset QR scan HTTP exception.', [
                'user_id' => request()->user()?->id,
                'asset_id_payload' => request()->input('asset_id'),
                // P1-37 (BE-23): whether a location came with the scan, never the location itself.
                'has_location' => request()->filled('latitude') && request()->filled('longitude'),
                'exception' => $e::class,
                'status_code' => $e->getStatusCode(),
                'message' => $e->getMessage(),
            ]);

            return $this->responseData([
                'success' => false,
                'near' => false,
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Request not allowed',
                'asset_info' => null,
                'maintenance_schedule' => null,
                'open_work_order' => null,
                'has_open_work_order' => false,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Asset QR scan failed unexpectedly.', [
                'user_id' => request()->user()?->id,
                'asset_id_payload' => request()->input('asset_id'),
                // P1-37 (BE-23): whether a location came with the scan, never the location itself.
                'has_location' => request()->filled('latitude') && request()->filled('longitude'),
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return $this->responseData([
                'success' => false,
                'near' => false,
                'message' => app()->hasDebugModeEnabled()
                    ? ('QR scan failed: ' . ($e->getMessage() !== '' ? $e->getMessage() : $e::class))
                    : 'QR scan failed. Please try again or contact support.',
                'asset_info' => null,
                'maintenance_schedule' => null,
                'open_work_order' => null,
                'has_open_work_order' => false,
            ], 200);
        }
    }

    /**
     * Resolve the deepest (leaf) category from the loaded category chain.
     * Category hierarchy: Category (level 1) → Sub Category (level 2) → Type (level 3).
     * Returns the deepest loaded level so the mobile can display "HVAC System", etc.
     *
     * @param  \App\Models\Asset  $asset
     * @return \App\Models\AssetCategory|null
     */
    private function resolveLeafCategory(\App\Models\Asset $asset): ?\App\Models\AssetCategory
    {
        $category = $asset->relationLoaded('category') ? $asset->category : null;

        if (! $category) {
            return null;
        }

        return $category;
    }
}
