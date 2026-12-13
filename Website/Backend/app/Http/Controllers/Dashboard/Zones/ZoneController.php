<?php

namespace App\Http\Controllers\Dashboard\Zones;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Zones\StoreZoneRequest;
use App\Http\Requests\Dashboard\Zones\UpdateZoneRequest;
use App\Http\Resources\Dashboard\ZoneResource;
use App\Services\ZoneService;
use App\Traits\HandlesSiteScoping;

class ZoneController extends Controller
{
    use HandlesSiteScoping;

    public function __construct(
        private ZoneService $zoneService
    ) {
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_LIST)->only(['index', 'show']);
        $this->middleware('permission:'.PermissionEnum::SITES_EDIT)->except(['index', 'show']);
        $this->middleware('current.site')->only(['index', 'store']);
    }

    /**
     * Display a listing of zones. Site-scoped by current_site_id for non-admin.
     */
    public function index()
    {
        $zones = $this->zoneService->list(
            withRelations: ['site', 'building', 'building.site'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->getSiteScopeCallback()
        );

        return ZoneResource::collection($zones);
    }

    /**
     * Store a newly created zone. Non-admin: site_id from current_site_id.
     */
    public function store(StoreZoneRequest $request)
    {
        $data = $request->validated();
        $this->setSiteIdForCreate($data);

        $zone = $this->zoneService->create($data);

        return $this->responseResource(
            ZoneResource::make($zone),
            ['message' => 'Zone created successfully'],
            201
        );
    }

    /**
     * Display the specified zone.
     */
    public function show(string $id)
    {
        $zone = $this->zoneService->findFirst(['id' => $id], null, true);

        if (! $zone) {
            return $this->showMessage('Zone not found', 404);
        }

        $this->authorizeSiteAccessFor($zone);

        $this->zoneService->loadRelations($zone, ['site', 'building', 'building.site']);

        return ZoneResource::make($zone);
    }

    /**
     * Update the specified zone.
     */
    public function update(UpdateZoneRequest $request, string $id)
    {
        $zone = $this->zoneService->findFirst(['id' => $id], null, true);

        if (! $zone) {
            return $this->showMessage('Zone not found', 404);
        }

        $this->authorizeSiteAccessFor($zone);

        $data = $request->validated();
        if (! request()->user()->isSuperAdminOrCompanyAdmin()) {
            unset($data['site_id']);
        }
        $zone = $this->zoneService->update($zone, $data);

        return $this->responseResource(
            ZoneResource::make($zone),
            ['message' => 'Zone updated successfully']
        );
    }

    /**
     * Remove the specified zone.
     */
    public function destroy(string $id)
    {
        $zone = $this->zoneService->findFirst(['id' => $id], null, true);

        if (! $zone) {
            return $this->showMessage('Zone not found', 404);
        }

        $this->authorizeSiteAccessFor($zone);

        $this->zoneService->delete($zone);

        return $this->showMessage('Zone deleted successfully');
    }
}
