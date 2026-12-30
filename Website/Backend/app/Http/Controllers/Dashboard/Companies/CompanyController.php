<?php

namespace App\Http\Controllers\Dashboard\Companies;

use App\Enums\ExportBatchType;
use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Exports\CompanyExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Companies\StoreCompanyRequest;
use App\Http\Requests\Dashboard\Companies\UpdateCompanyRequest;
use App\Http\Resources\Dashboard\CompanyResource;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Services\CompanyService;
use App\Support\QueuedListExport;
use App\Support\WritesListExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompanyController extends Controller implements WritesListExport
{
    /**
     * Company controller constructor.
     *
     * @param  \App\Services\CompanyService $companyService
     */
    public function __construct(
        private CompanyService $companyService,
        private CompanyExport $companyExport
    ) {
        $this->middleware('permission:'.PermissionEnum::COMPANIES_VIEW_LIST)->only(['index', 'stats', 'export']);
        $this->middleware('permission:'.PermissionEnum::COMPANIES_EXPORT)->only('export');
        // Company settings should only be visible/editable by Admin/Super Admin.
        $this->middleware('permission:'.PermissionEnum::COMPANIES_CONFIGURE_SETTINGS)->only(['show', 'update']);
        $this->middleware('permission:'.PermissionEnum::COMPANIES_CREATE)->only(['store']);
        $this->middleware('permission:'.PermissionEnum::COMPANIES_DELETE)->only(['destroy']);
    }

    /**
     * Display a listing of companies.
     */
    public function index(Request $request)
    {
        $companyIds = $this->visibleCompanyIds($request->user());
        if ($companyIds === []) {
            return CompanyResource::collection(collect());
        }

        $companies = $this->companyService->list(
            withRelations: [],
            withCountRelations: ['sites'],
            orderBy: 'created_at',
            orderType: 'desc',
            enableDefaultSort: true,
            callback: $companyIds === null ? null : fn ($q) => $q->whereIn('id', $companyIds)
        );

        // Get asset and user counts per company
        $counts = $this->companyService->getCountsPerCompany($companies);

        // Attach counts to companies
        foreach ($companies as $company) {
            $company->assets_count = $counts['assets'][$company->id] ?? 0;
            $company->users_count = $counts['users'][$company->id] ?? 0;
        }

        return CompanyResource::collection($companies);
    }

    /**
     * Export companies to Excel (same columns as index). Uses the same query-string filters as index
     * (type, industry, search_key, etc. via BaseQueryBuilder). Pagination params are ignored.
     */
    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        // P1-39 (PERF-09): ?async=1 builds the file on the exports queue; poll the returned status_url.
        if (QueuedListExport::wanted($request)) {
            return QueuedListExport::queue($request, ExportBatchType::COMPANIES);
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

        $companyIds = $this->visibleCompanyIds($request->user());

        $companies = $this->companyService->list(
            withRelations: [],
            withCountRelations: ['sites'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $companyIds === null ? null : fn ($q) => $q->whereIn('id', $companyIds),
            paginate: false
        );

        // Asset and user counts are read once per 500 companies as the rows stream out.
        $companies = $companies->chunk(500)->flatMap(function ($chunk) {
            $counts = $this->companyService->getCountsPerCompany($chunk);

            foreach ($chunk as $company) {
                $company->assets_count = $counts['assets'][$company->id] ?? 0;
                $company->users_count = $counts['users'][$company->id] ?? 0;
            }

            return $chunk;
        });

        $path = $this->companyExport->build($companies);

        return [
            'path' => $path,
            'rows' => $this->companyExport->rowsWritten,
            'filename' => 'companies_export_' . date('Y-m-d') . '.xlsx',
        ];
    }

    /**
     * Store a newly created company.
     */
    public function store(StoreCompanyRequest $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $company = $this->companyService->create($request->validated());

        return $this->responseResource(
            CompanyResource::make($company),
            ['message' => 'Company created successfully'],
            201
        );
    }

    /**
     * Display the specified company.
     */
    public function show(string $id)
    {
        $company = $this->companyService->findFirst(['id' => $id], null, true);

        if (! $company) {
            return $this->showMessage('Company not found', 404);
        }

        /** @var Company $company */
        $this->authorizeCompanyAccess($company);

        $this->companyService->loadRelations($company, ['sites']);

        return CompanyResource::make($company);
    }

    /**
     * Update the specified company.
     */
    public function update(UpdateCompanyRequest $request, string $id)
    {
        $company = $this->companyService->findFirst(['id' => $id], null, true);

        if (! $company) {
            return $this->showMessage('Company not found', 404);
        }

        abort_unless($request->user()?->isSuperAdminOrCompanyAdmin(), 403);

        /** @var Company $company */
        $this->authorizeCompanyAccess($company);

        $data = $request->validated();

        // DB default is false; treat null as "not provided" to avoid accidentally storing null/triggering rules.
        if (array_key_exists('two_factor_required', $data) && $data['two_factor_required'] === null) {
            unset($data['two_factor_required']);
        }

        // Only super admin or users with the companies.toggle_2fa permission can change the 2FA requirement.
        // Silently drop the field when the caller is not authorised so other fields in the same
        // request still save correctly.
        if (array_key_exists('two_factor_required', $data)) {
            $user = $request->user();
            $canToggle2Fa = $user?->isSuperAdmin()
                || $user?->hasPermissionTo(PermissionEnum::COMPANIES_TOGGLE_2FA);

            if (! $canToggle2Fa) {
                unset($data['two_factor_required']);
            }
        }

        // SEC-12: the licence limits are set by the platform, not by the company's own admins.
        if (! $request->user()?->isSuperAdmin()) {
            unset($data['max_sites'], $data['max_assets'], $data['max_users']);
        }

        $company = $this->companyService->update($company, $data);

        return $this->responseResource(
            CompanyResource::make($company),
            ['message' => 'Company updated successfully']
        );
    }

    /**
     * Remove the specified company.
     */
    public function destroy(string $id)
    {
        $company = $this->companyService->findFirst(['id' => $id], null, true);

        if (! $company) {
            return $this->showMessage('Company not found', 404);
        }

        /** @var Company $company */
        $this->authorizeCompanyAccess($company);

        // P1-27 (BE-20, owner decision 15 Dec): a company is deleted only after every
        // site under it is archived or deleted. Archived sites are hidden by default.
        if ($company->sites()->exists()) {
            return $this->showMessage('Archive or delete every site of this company before deleting it.', 422);
        }

        $this->companyService->delete($company);

        return $this->showMessage('Company deleted successfully');
    }

    /**
     * Get company statistics for dashboard cards.
     *
     * Returns:
     * - total_companies: Total count of companies
     * - total_sites: Total count of sites across all companies
     * - active_users: Count of users with active status
     * - industries: Count of distinct industries
     */
    public function stats(Request $request)
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return $this->responseWithData([
                'total_companies' => Company::count(),
                'total_sites' => Site::count(),
                'active_users' => User::where('status', UserStatusEnum::ACTIVE)->count(),
                'industries' => Company::whereNotNull('industry')
                    ->distinct('industry')
                    ->count('industry'),
            ]);
        }

        $companyScope = Company::query();
        if ($user->isCompanyAdmin()) {
            $cid = $user->resolveCompanyIdFromContext();
            if ($cid === null) {
                return $this->responseWithData([
                    'total_companies' => 0,
                    'total_sites' => 0,
                    'active_users' => 0,
                    'industries' => 0,
                ]);
            }
            $companyScope->where('id', $cid);
        } elseif ($user->hasRole(UserRoleEnum::SITE_MANAGER)) {
            $ids = $user->getCompanyIdsFromAssignedSites();
            if ($ids === []) {
                return $this->responseWithData([
                    'total_companies' => 0,
                    'total_sites' => 0,
                    'active_users' => 0,
                    'industries' => 0,
                ]);
            }
            $companyScope->whereIn('id', $ids);
        } else {
            $cid = $user->resolveCompanyIdFromContext();
            if ($cid === null) {
                return $this->responseWithData([
                    'total_companies' => 0,
                    'total_sites' => 0,
                    'active_users' => 0,
                    'industries' => 0,
                ]);
            }
            $companyScope->where('id', $cid);
        }

        $companyIds = (clone $companyScope)->pluck('id');

        $totalCompanies = (clone $companyScope)->count();
        $totalSites = $companyIds->isEmpty()
            ? 0
            : Site::query()->whereIn('company_id', $companyIds)->count();

        $activeUsers = User::query()
            ->where('status', UserStatusEnum::ACTIVE)
            ->where(function ($q) use ($companyIds) {
                if ($companyIds->isEmpty()) {
                    $q->whereRaw('1 = 0');

                    return;
                }
                $q->whereHas('currentSiteById', fn ($s) => $s->whereIn('company_id', $companyIds))
                    ->orWhereHas('assignedSites', fn ($s) => $s->whereIn('company_id', $companyIds));
            })
            ->count();

        $industries = (clone $companyScope)->whereNotNull('industry')
            ->distinct('industry')
            ->count('industry');

        return $this->responseWithData([
            'total_companies' => $totalCompanies,
            'total_sites' => $totalSites,
            'active_users' => $activeUsers,
            'industries' => $industries,
        ]);
    }

    private function visibleCompanyIds(User $user): ?array
    {
        if ($user->isSuperAdmin()) {
            return null;
        }

        return $user->hasRole(UserRoleEnum::SITE_MANAGER)
            ? $user->getCompanyIdsFromAssignedSites()
            : array_filter([$user->company_id ?? $user->resolveCompanyIdFromContext()]);
    }

    private function authorizeCompanyAccess(Company $company): void
    {
        $user = request()->user();
        if ($user->isSuperAdmin()) {
            return;
        }

        if ($user->isCompanyAdmin()) {
            $cid = $user->resolveCompanyIdFromContext();
            if ($cid !== null && (int) $company->id === (int) $cid) {
                return;
            }
        }

        if ($user->hasRole(UserRoleEnum::SITE_MANAGER)) {
            $ids = $user->getCompanyIdsFromAssignedSites();
            if (in_array((int) $company->id, array_map('intval', $ids), true)) {
                return;
            }
        }

        $contextCompanyId = $user->resolveCompanyIdFromContext();
        if ($contextCompanyId !== null && (int) $company->id === (int) $contextCompanyId) {
            return;
        }

        abort(403, __('auth.unauthorized'));
    }
}
