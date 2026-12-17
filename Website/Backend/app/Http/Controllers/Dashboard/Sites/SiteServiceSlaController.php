<?php

namespace App\Http\Controllers\Dashboard\Sites;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\SiteSlas\StoreSiteServiceSlaRequest;
use App\Http\Requests\Dashboard\SiteSlas\UpdateSiteServiceSlaRequest;
use App\Http\Resources\Dashboard\SiteServiceSlaResource;
use App\Models\SiteServiceSla;
use App\Services\SiteServiceSlaService;
use App\Traits\HandlesSiteScoping;

class SiteServiceSlaController extends Controller
{
    use HandlesSiteScoping;

    public function __construct(
        private SiteServiceSlaService $siteServiceSlaService
    ) {
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_LIST.'|'.PermissionEnum::COMPANIES_VIEW_LIST)->only(['index', 'show']);
        $this->middleware('permission:'.PermissionEnum::SITES_EDIT)->except(['index', 'show']);
        $this->middleware('current.site')->only(['index', 'store']);
    }

    /**
     * Display a listing of SLA configurations. Site-scoped by current_site_id for non-admin.
     */
    public function index()
    {
        $slas = $this->siteServiceSlaService->list(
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

        $exists = SiteServiceSla::query()
            ->where('site_id', $data['site_id'] ?? null)
            ->where('service_type', $data['service_type'])
            ->where('priority', $data['priority'])
            ->exists();

        if ($exists) {
            return $this->showMessage('SLA already exists for this site, service type, and priority', 422);
        }

        // P1-29 (INT-10): a deleted SLA no longer blocks setting the same one again.
        SiteServiceSla::onlyTrashed()
            ->where('site_id', $data['site_id'] ?? null)
            ->where('service_type', $data['service_type'])
            ->where('priority', $data['priority'])
            ->forceDelete();

        $sla = $this->siteServiceSlaService->create($data);

        return $this->responseResource(
            SiteServiceSlaResource::make($sla),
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

        return SiteServiceSlaResource::make($sla);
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

        $effectiveSiteId = $data['site_id'] ?? $sla->site_id;
        $effectiveServiceType = $data['service_type'] ?? $sla->service_type;
        $effectivePriority = $data['priority'] ?? $sla->priority;

        $exists = SiteServiceSla::query()
            ->where('id', '!=', $sla->id)
            ->where('site_id', $effectiveSiteId)
            ->where('service_type', $effectiveServiceType)
            ->where('priority', $effectivePriority)
            ->exists();

        if ($exists) {
            return $this->showMessage('SLA already exists for this site, service type, and priority', 422);
        }

        // P1-29 (INT-10): a deleted SLA with the same keys no longer blocks the change.
        SiteServiceSla::onlyTrashed()
            ->where('id', '!=', $sla->id)
            ->where('site_id', $effectiveSiteId)
            ->where('service_type', $effectiveServiceType)
            ->where('priority', $effectivePriority)
            ->forceDelete();

        $sla = $this->siteServiceSlaService->update($sla, $data);

        return $this->responseResource(
            SiteServiceSlaResource::make($sla),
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
}
