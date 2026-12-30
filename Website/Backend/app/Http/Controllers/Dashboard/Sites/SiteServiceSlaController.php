<?php

namespace App\Http\Controllers\Dashboard\Sites;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\SiteSlas\StoreSiteServiceSlaRequest;
use App\Http\Requests\Dashboard\SiteSlas\UpdateSiteServiceSlaRequest;
use App\Http\Resources\Dashboard\SiteServiceSlaResource;
use App\Models\Department;
use App\Models\Site;
use App\Models\SiteServiceSla;
use App\Services\SiteServiceSlaService;
use App\Support\LegacyServiceTypes;
use App\Traits\HandlesSiteScoping;

class SiteServiceSlaController extends Controller
{
    use HandlesSiteScoping;

    public function __construct(
        private SiteServiceSlaService $siteServiceSlaService
    ) {
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_LIST.'|'.PermissionEnum::COMPANIES_VIEW_LIST)->only(['index', 'show']);
        $this->middleware('permission:'.PermissionEnum::SITES_EDIT_SLA)->except(['index', 'show']);
        $this->middleware('current.site')->only(['index', 'store']);
    }

    /**
     * Display a listing of SLA configurations. Site-scoped by current_site_id for non-admin.
     */
    public function index()
    {
        $slas = $this->siteServiceSlaService->list(
            withRelations: ['department'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->getSiteScopeCallback()
        );

        return SiteServiceSlaResource::collection($slas);
    }

    /**
     * Store a newly created SLA configuration. Non-admin: site_id from current_site_id.
     */
    public function store(StoreSiteServiceSlaRequest $request)
    {
        $data = $request->validated();
        $this->setSiteIdForCreate($data);

        $error = $this->resolveDepartment($data, isset($data['site_id']) ? (int) $data['site_id'] : null, null);
        if ($error !== null) {
            return $this->showMessage($error, 422);
        }

        $exists = SiteServiceSla::query()
            ->where('site_id', $data['site_id'] ?? null)
            ->where('department_id', $data['department_id'])
            ->where('priority', $data['priority'])
            ->exists();

        if ($exists) {
            return $this->showMessage('SLA already exists for this site, department, and priority', 422);
        }

        // P1-29 (INT-10): a deleted SLA no longer blocks setting the same one again.
        SiteServiceSla::onlyTrashed()
            ->where('site_id', $data['site_id'] ?? null)
            ->where('department_id', $data['department_id'])
            ->where('priority', $data['priority'])
            ->forceDelete();

        $sla = $this->siteServiceSlaService->create($data);

        return $this->responseResource(
            SiteServiceSlaResource::make($sla->load('department')),
            ['message' => 'Site service SLA created successfully'],
            201
        );
    }

    /**
     * Display the specified SLA configuration.
     */
    public function show(string $id)
    {
        $sla = $this->siteServiceSlaService->findFirst(['id' => $id], null, true);

        if (! $sla) {
            return $this->showMessage('Site service SLA not found', 404);
        }

        $this->authorizeSiteAccessFor($sla);

        return SiteServiceSlaResource::make($sla->load('department'));
    }

    /**
     * Update the specified SLA configuration.
     */
    public function update(UpdateSiteServiceSlaRequest $request, string $id)
    {
        $sla = $this->siteServiceSlaService->findFirst(['id' => $id], null, true);

        if (! $sla) {
            return $this->showMessage('Site service SLA not found', 404);
        }

        $this->authorizeSiteAccessFor($sla);

        $data = $request->validated();
        if (! request()->user()->isSuperAdminOrCompanyAdmin()) {
            unset($data['site_id']);
        }

        $effectiveSiteId = (int) ($data['site_id'] ?? $sla->site_id);
        $effectivePriority = $data['priority'] ?? $sla->priority;

        $error = $this->resolveDepartment($data, $effectiveSiteId, $sla->department_id !== null ? (int) $sla->department_id : null);
        if ($error !== null) {
            return $this->showMessage($error, 422);
        }
        $effectiveDepartmentId = $data['department_id'];

        $exists = SiteServiceSla::query()
            ->where('id', '!=', $sla->id)
            ->where('site_id', $effectiveSiteId)
            ->where('department_id', $effectiveDepartmentId)
            ->where('priority', $effectivePriority)
            ->exists();

        if ($exists) {
            return $this->showMessage('SLA already exists for this site, department, and priority', 422);
        }

        // P1-29 (INT-10): a deleted SLA with the same keys no longer blocks the change.
        SiteServiceSla::onlyTrashed()
            ->where('id', '!=', $sla->id)
            ->where('site_id', $effectiveSiteId)
            ->where('department_id', $effectiveDepartmentId)
            ->where('priority', $effectivePriority)
            ->forceDelete();

        $sla = $this->siteServiceSlaService->update($sla, $data);

        return $this->responseResource(
            SiteServiceSlaResource::make($sla->load('department')),
            ['message' => 'Site service SLA updated successfully']
        );
    }

    /**
     * Remove the specified SLA configuration.
     */
    public function destroy(string $id)
    {
        $sla = $this->siteServiceSlaService->findFirst(['id' => $id], null, true);

        if (! $sla) {
            return $this->showMessage('Site service SLA not found', 404);
        }

        $this->authorizeSiteAccessFor($sla);

        $this->siteServiceSlaService->delete($sla);

        return $this->showMessage('Site service SLA deleted successfully');
    }
    /**
     * P1-31 (D1): an SLA is set per department of the site's company. An old app's
     * service_type is mapped to the same-named department, else Maintenance. Fills
     * $data['department_id'] and returns an error message, or null.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveDepartment(array &$data, ?int $siteId, ?int $currentDepartmentId): ?string
    {
        $companyId = $siteId !== null ? Site::withoutGlobalScopes()->whereKey($siteId)->value('company_id') : null;
        if ($companyId === null) {
            return 'Choose a site first.';
        }

        $departmentId = isset($data['department_id']) ? (int) $data['department_id'] : null;
        if ($departmentId === null && isset($data['service_type'])) {
            $departmentId = LegacyServiceTypes::departmentId((int) $companyId, (int) $data['service_type']);
        }
        $departmentId ??= $currentDepartmentId;
        unset($data['service_type']);

        if ($departmentId === null) {
            return 'Choose a department.';
        }

        $valid = Department::query()
            ->whereKey($departmentId)
            ->where('company_id', $companyId)
            ->where('active', true)
            ->exists();
        if (! $valid) {
            return 'Choose an active department of the site\'s company.';
        }

        $data['department_id'] = $departmentId;

        return null;
    }
}
