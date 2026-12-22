<?php

namespace App\Http\Controllers\Dashboard\Sites;

use App\Enums\AssetStatusEnum;
use App\Enums\ExportBatchStatus;
use App\Enums\ExportBatchType;
use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Exports\SiteDataExport;
use App\Exports\SiteScopedFullDataExport;
use App\Exports\SiteTemplateExport;
use App\Exports\StreamingXlsxXml;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Sites\AssignSiteManagerRequest;
use App\Http\Requests\Dashboard\Sites\ImportSitesRequest;
use App\Http\Requests\Dashboard\Sites\StoreSiteRequest;
use App\Http\Requests\Dashboard\Sites\UpdateSiteRequest;
use App\Http\Resources\Dashboard\SiteResource;
use App\Jobs\GenerateSiteFullExportJob;
use App\Models\ExportBatch;
use App\Models\Site;
use App\Models\User;
use App\Services\Industrial\SiteDomainGuard;
use App\Services\QueuedImportService;
use App\Services\SiteService;
use App\Support\PublicErrorMessage;
use App\Support\QueuedListExport;
use App\Support\SiteExportScope;
use App\Support\TranslatableSearch;
use App\Support\WritesListExport;
use App\Traits\HandlesSiteScoping;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SiteController extends Controller implements WritesListExport
{
    use HandlesSiteScoping;

    public function __construct(
        private SiteService $siteService,
        private SiteTemplateExport $siteTemplateExport,
        private SiteDataExport $siteDataExport,
        private SiteScopedFullDataExport $siteScopedFullDataExport,
        private QueuedImportService $queuedImportService
    ) {
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_LIST)->only(['index']);
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_DETAILS)->only(['show']);
        $this->middleware('permission:'.PermissionEnum::SITES_CREATE)->only(['store']);
        $this->middleware('permission:'.PermissionEnum::SITES_EDIT)->only(['update']);
        $this->middleware('permission:'.PermissionEnum::SITES_DELETE)->only(['destroy']);
        $this->middleware('permission:'.PermissionEnum::SITES_EXPORT)->only(['export', 'exportFull']);
        $this->middleware('permission:'.PermissionEnum::SITES_IMPORT_BULK)->only(['import']);
        $this->middleware('permission:'.PermissionEnum::SITES_DOWNLOAD_TEMPLATE)->only(['downloadTemplate']);
        $this->middleware('permission:'.PermissionEnum::SITES_DEACTIVATE)->only(['deactivate']);
        $this->middleware('permission:'.PermissionEnum::SITES_ASSIGN_MANAGER)->only(['assignManager']);
    }

    /**
     * Display a listing of sites.
     * Super admin: all sites. Everyone else: only sites from site membership (and current_site_id when set).
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (! $user->isSuperAdmin() && $user->getAssignedSiteIdsForListing() === []) {
            return SiteResource::collection(collect());
        }

        $searchKey = $this->pullSitesSearchKey($request);

        $sites = $this->siteService->list(
            // P1-39 (PERF-02e): counted in SQL instead of loading every zone and user of every site.
            withRelations: ['company', 'manager'],
            withCountRelations: [
                'zones as zones_count',
                'users as users_count',
                'assets as assets_count',
                'assets as active_assets_count' => fn ($query) => $query->where('status', AssetStatusEnum::OPERATIONAL),
                'employees as employees_count',
                'workOrders as open_requests_count' => fn ($query) => $query->whereIn('status', WorkOrderStatusEnum::openStatuses()),
                'workOrders as overdue_ppm_count' => fn ($query) => $query->overduePpmWorkOrders(),
            ],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->sitesIndexScopeCallback($user, $searchKey)
        );

        return SiteResource::collection($sites);
    }

    /**
     * Export sites to Excel with the same filters as index (company_id, status, site_type, search_key, etc.).
     * Pagination query params are ignored.
     */
    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        // P1-39 (PERF-09): ?async=1 builds the file on the exports queue; poll the returned status_url.
        if (QueuedListExport::wanted($request)) {
            return QueuedListExport::queue($request, ExportBatchType::SITES);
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

        $searchKey = $this->pullSitesSearchKey($request);

        $sites = $this->siteService->list(
            withRelations: ['company', 'manager'],
            withCountRelations: [
                'assets as assets_count',
                'assets as active_assets_count' => fn ($query) => $query->where('status', AssetStatusEnum::OPERATIONAL),
                'employees as employees_count',
                'workOrders as open_requests_count' => fn ($query) => $query->whereIn('status', WorkOrderStatusEnum::openStatuses()),
                'workOrders as overdue_ppm_count' => fn ($query) => $query->overduePpmWorkOrders(),
            ],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->sitesIndexScopeCallback($request->user(), $searchKey),
            paginate: false
        );

        $path = $this->siteDataExport->build($sites);

        return [
            'path' => $path,
            'rows' => $this->siteDataExport->rowsWritten,
            'filename' => 'sites_export_' . date('Y-m-d') . '.xlsx',
        ];
    }

    /**
     * Export all site-scoped business data as one Excel workbook (one sheet per entity).
     *
     * Always queues (202). Sync builds behind Cloudflare hit Error 504 before the file is ready.
     * Frontend: on 202 poll status_url until completed, then GET download_url and save as .xlsx.
     * Prefer ?site_id= to limit scope. Pass ?sync=1 only on local/dev (no Cloudflare proxy).
     */
    public function exportFull(Request $request): BinaryFileResponse|JsonResponse
    {
        if (! $request->boolean('sync')) {
            return $this->queueExportFull($request);
        }

        $user = $request->user();
        $requestSiteId = $request->filled('site_id') ? (int) $request->input('site_id') : null;
        $siteIds = SiteExportScope::resolveSiteIds($user, $requestSiteId);

        if ($siteIds === []) {
            return $this->showMessage('No sites available for export.', 422);
        }

        if (function_exists('ini_set')) {
            @ini_set('memory_limit', '1024M');
            @set_time_limit(0);
        }

        try {
            $result = $this->siteScopedFullDataExport->build($siteIds);
            StreamingXlsxXml::assertValidXlsxFile($result['path']);
        } catch (\Throwable $e) {
            return $this->showMessage(PublicErrorMessage::for($e, 'Export failed.'), 500);
        }

        $filename = 'sites_export_full_' . date('Y-m-d_His') . '.xlsx';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response()->download($result['path'], $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8\'\'' . rawurlencode($filename),
            'X-Export-Filename' => $filename,
            'X-Content-Type-Options' => 'nosniff',
            'X-Export-Row-Count' => (string) ($result['rows'] ?? 0),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ])->deleteFileAfterSend(true);
    }

    private function queueExportFull(Request $request): JsonResponse
    {
        $user = $request->user();
        $requestSiteId = $request->filled('site_id') ? (int) $request->input('site_id') : null;
        $siteIds = SiteExportScope::resolveSiteIds($user, $requestSiteId);

        if ($siteIds === []) {
            return $this->showMessage('No sites available for export.', 422);
        }

        $options = array_filter([
            'site_id' => $requestSiteId,
        ], static fn ($v) => $v !== null && $v !== '');

        // Re-clicking "Export" must not stack another hour-long job behind the running one.
        // A live batch keeps updated_at fresh via progress writes; a stale one is treated as dead.
        $batch = ExportBatch::query()
            ->where('user_id', $user->id)
            ->where('type', ExportBatchType::SITE_FULL)
            ->whereIn('status', [ExportBatchStatus::PENDING, ExportBatchStatus::PROCESSING])
            ->where('updated_at', '>=', now()->subMinutes(15))
            ->latest('id')
            ->get()
            ->first(fn (ExportBatch $b) => ($b->options['site_id'] ?? null) === $requestSiteId);

        if (! $batch) {
            $batch = ExportBatch::query()->create([
                'uuid' => (string) Str::uuid(),
                'user_id' => $user->id,
                'type' => ExportBatchType::SITE_FULL,
                'status' => ExportBatchStatus::PENDING,
                'options' => $options,
            ]);

            // P1-37: the job puts itself on the exports queue (Horizon's supervisor-exports).
            GenerateSiteFullExportJob::dispatch($batch->id);
        }

        return response()->json([
            'message' => 'Export queued. Poll status, then download when completed.',
            'export_batch' => [
                'uuid' => $batch->uuid,
                'status' => $batch->status,
                'status_url' => url('/api/v1/exports/' . $batch->uuid),
                'download_url' => url('/api/v1/exports/' . $batch->uuid . '/download'),
            ],
        ], 202);
    }

    /**
     * @return array<int>
     */
    private function resolveExportSiteIds(Request $request, User $user): array
    {
        $requestSiteId = $request->filled('site_id') ? (int) $request->input('site_id') : null;

        return SiteExportScope::resolveSiteIds($user, $requestSiteId);
    }

    /**
     * Super admin: no extra filter. All other roles: sites from membership (+ current_site_id), same as index().
     */
    /**
     * Pull search_key so BaseQueryBuilder does not apply a narrow column search;
     * we search site name, company, and location (address/city) together (case-insensitive).
     */
    private function pullSitesSearchKey(Request $request): ?string
    {
        $searchKey = $request->input('search_key');
        $request->query->remove('search_key');
        $request->request->remove('search_key');

        if ($searchKey === null || $searchKey === '') {
            return null;
        }

        $trimmed = trim((string) $searchKey);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function sitesIndexScopeCallback(?User $user, ?string $searchKey = null): ?callable
    {
        $needsSiteScope = $user && ! $user->isSuperAdmin();
        $allowedIds = $needsSiteScope ? ($user->getAssignedSiteIdsForListing() ?? []) : null;

        if (! $needsSiteScope && $searchKey === null) {
            return null;
        }

        return function ($query) use ($needsSiteScope, $allowedIds, $searchKey) {
            if ($needsSiteScope) {
                if ($allowedIds === []) {
                    $query->whereRaw('0 = 1');

                    return;
                }
                $query->whereIn('id', $allowedIds);
            }

            if ($searchKey !== null) {
                $this->applySitesSearch($query, $searchKey);
            }
        };
    }

    /**
     * Case-insensitive search on:
     * - site name
     * - company (name + headquarters)
     * - location (address, city, country, and "City, Country" display form)
     *
     * @param  Builder<\App\Models\Site>  $query
     */
    private function applySitesSearch(Builder $query, string $searchKey): void
    {
        $like = TranslatableSearch::likePattern($searchKey);

        $query->where(function (Builder $group) use ($searchKey, $like) {
            // Site name (+ client name / address translations)
            TranslatableSearch::apply($group, ['name', 'address', 'client_name'], $searchKey);

            // Location columns (UI shows e.g. "Cairo, Egypt")
            TranslatableSearch::whereLike($group, 'city', $searchKey, 'or');
            TranslatableSearch::whereLike($group, 'country', $searchKey, 'or');
            $group->orWhereRaw(
                "LOWER(CONCAT(COALESCE(`city`, ''), ', ', COALESCE(`country`, ''))) LIKE ?",
                [$like]
            );

            // Company
            $group->orWhereHas('company', function (Builder $companyQuery) use ($searchKey) {
                $companyQuery->where(function (Builder $cq) use ($searchKey) {
                    TranslatableSearch::whereLike($cq, 'name', $searchKey);
                    TranslatableSearch::whereLike($cq, 'headquarters', $searchKey, 'or');
                });
            });
        });
    }

    /**
     * Download Excel template for bulk site import (dropdowns + Companies reference sheet).
     *
     * Optional query params (same idea as assets template):
     * - company_code: prefix for suggested Site Code column (A), combined with year + sequence (max 10 chars)
     * - quantity: how many rows to pre-fill in column A
     *
     * If company_code is omitted, the current user's site company name may be used to suggest codes (up to 100 rows).
     */
    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $user = $request->user();

        $companyName = null;
        if ($user?->current_site_id) {
            $companyName = Site::query()
                ->with('company')
                ->find($user->current_site_id)
                ?->company
                ?->name;
        } elseif ($user) {
            $site = $user->currentSite()->first();
            if ($site) {
                $site->load('company');
                $companyName = $site->company?->name;
            }
        }

        $options = [
            'company_code' => $request->query('company_code'),
            'company_name' => $companyName,
            'quantity' => $request->query('quantity') !== null ? (int) $request->query('quantity') : null,
        ];

        $path = $this->siteTemplateExport->build($options);
        $filename = 'sites_template_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Import sites from the template. Pass company_id in multipart form (like site_id for assets).
     * Non-admin: company_id defaults from the current site's company when omitted.
     */
    public function import(ImportSitesRequest $request)
    {
        $user = $request->user();

        $companyId = $request->validated('company_id') ?? $user->company_id ?? $user->resolveCompanyIdFromContext();

        if ($companyId === null) {
            return $this->showMessage(
                'company_id is required when it cannot be derived from your current site.',
                422
            );
        }

        $this->authorizeCompanyDestination($user, (int) $companyId);

        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::SITES,
            ['company_id' => (int) $companyId],
            (int) $user->id
        );

        return $this->responseData(
            $this->queuedImportService->toAcceptedPayload($batch),
            202
        );
    }

    /**
     * Store a newly created site.
     */
    public function store(StoreSiteRequest $request)
    {
        $data = $request->validated();
        $this->authorizeCompanyDestination($request->user(), (int) $data['company_id']);
        app(SiteDomainGuard::class)->prepareCreate($data);
        $site = $this->siteService->create($data);

        return $this->responseResource(
            SiteResource::make($site),
            ['message' => __('messages.site.created_successfully')],
            201
        );
    }

    /**
     * Display the specified site.
     * Non–super-admin: only if the site is in their membership (or current_site_id); see Gate `access-site`.
     */
    public function show(string $id)
    {
        $site = $this->siteService->findFirst(['id' => $id], null, true);

        if (! $site) {
            return $this->showMessage(__('messages.site.not_found'), 404);
        }

        /** @var \App\Models\Site $site */
        $this->authorizeSiteAccessFor($site);

        $this->siteService->loadRelations($site, ['company', 'zones', 'users', 'manager']);
        $site->loadCount([
            'buildings as building_count',
            'assets as assets_count',
            'assets as active_assets_count' => fn ($query) => $query
                ->where('status', '!=', AssetStatusEnum::OFFLINE),
            'workOrders as open_requests_count' => fn ($query) => $query
                ->where('status', '!=', WorkOrderStatusEnum::CLOSED),
            'workOrders as overdue_ppm_count' => fn ($query) => $query
                ->where('work_order_type', WorkOrderTypeEnum::PPM)
                ->whereNull('completed_at')
                ->where(function ($q) {
                    $q->where(function ($inner) {
                        $inner->whereNotNull('assignment_expires_at')
                            ->where('assignment_expires_at', '<', now());
                    })->orWhere(function ($inner) {
                        $inner->whereNull('assignment_expires_at')
                            ->whereDate('ppm_due_date', '<', now()->toDateString());
                    });
                }),
        ]);

        return SiteResource::make($site);
    }

    /**
     * Update the specified site.
     * Non–super-admin: membership / current_site; see Gate `access-site`.
     */
    public function update(UpdateSiteRequest $request, string $id)
    {
        $site = $this->siteService->findFirst(['id' => $id], null, true);

        if (! $site) {
            return $this->showMessage(__('messages.site.not_found'), 404);
        }

        $this->authorizeSiteAccessFor($site);

        $data = $request->validated();
        if (isset($data['company_id'])) {
            $this->authorizeCompanyDestination($request->user(), (int) $data['company_id']);
        }
        app(SiteDomainGuard::class)->prepareUpdate($site, $data);
        $site = $this->siteService->update($site, $data);

        return $this->responseResource(
            SiteResource::make($site),
            ['message' => __('messages.site.updated_successfully')]
        );
    }

    private function authorizeCompanyDestination(User $user, int $companyId): void
    {
        abort_unless($user->isSuperAdmin() || ($user->company_id ?? $user->resolveCompanyIdFromContext()) === $companyId, 403);
    }

    /**
     * Deactivate the specified site (set status = INACTIVE).
     * Non–super-admin: membership / current_site; see Gate `access-site`.
     */
    public function deactivate(string $id): JsonResponse
    {
        $site = $this->siteService->findFirst(['id' => $id], null, true);

        if (! $site) {
            return $this->showMessage(__('messages.site.not_found'), 404);
        }

        /** @var \App\Models\Site $site */
        $this->authorizeSiteAccessFor($site);

        $site->update(['status' => SiteStatusEnum::INACTIVE]);

        return $this->responseResource(
            SiteResource::make($site),
            ['message' => 'Site deactivated successfully']
        );
    }

    /**
     * Assign a site manager to a site.
     * Non–super-admin: membership / current_site; see Gate `access-site`.
     */
    public function assignManager(AssignSiteManagerRequest $request, string $id): JsonResponse
    {
        $site = $this->siteService->findFirst(['id' => $id], null, true);

        if (! $site) {
            return $this->showMessage(__('messages.site.not_found'), 404);
        }

        /** @var \App\Models\Site $site */
        $this->authorizeSiteAccessFor($site);

        $site = $this->siteService->assignSiteManager($site, $request->validated()['site_manager_id']);

        return $this->responseResource(
            SiteResource::make($site),
            ['message' => __('messages.site.manager_assigned_successfully')]
        );
    }

    /**
     * Remove the specified site.
     * Non–super-admin: membership / current_site; see Gate `access-site`.
     */
    public function destroy(string $id)
    {
        $site = $this->siteService->findFirst(['id' => $id], null, true);

        if (! $site) {
            return $this->showMessage(__('messages.site.not_found'), 404);
        }

        $this->authorizeSiteAccessFor($site);

        $this->siteService->delete($site);

        return $this->showMessage(__('messages.site.deleted_successfully'));
    }
}
