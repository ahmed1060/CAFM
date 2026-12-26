<?php

namespace App\Http\Controllers\Dashboard\Buildings;

use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Exports\BuildingTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Buildings\ImportBuildingsRequest;
use App\Http\Requests\Dashboard\Buildings\StoreBuildingRequest;
use App\Http\Requests\Dashboard\Buildings\UpdateBuildingRequest;
use App\Http\Resources\Dashboard\BuildingResource;
use App\Http\Resources\Dashboard\FloorResource;
use App\Http\Resources\Dashboard\UnitResource;
use App\Services\BuildingService;
use App\Services\FloorService;
use App\Services\QueuedImportService;
use App\Services\UnitService;
use App\Traits\HandlesSiteScoping;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BuildingController extends Controller
{
    use HandlesSiteScoping;

    public function __construct(
        private BuildingService $buildingService,
        private FloorService $floorService,
        private UnitService $unitService,
        private BuildingTemplateExport $buildingTemplateExport,
        private QueuedImportService $queuedImportService
    ) {
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_LIST.'|'.PermissionEnum::CORRECTIVE_VIEW_LIST)->only(['index', 'floors', 'units']);
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_LIST)->only('show');
        $this->middleware('permission:'.PermissionEnum::SITES_EDIT)->except(['index', 'show', 'floors', 'units']);
        $this->middleware('permission:'.PermissionEnum::SITES_DELETE_LOCATIONS)->only('destroy');
        $this->middleware('current.site')->only(['index', 'store', 'downloadTemplate', 'import']);
    }

    /**
     * Download Excel template for bulk building import.
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        $path = $this->buildingTemplateExport->build();
        $filename = 'buildings_template_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Import buildings from template. Pass site_id in form (defaults to current site).
     */
    public function import(ImportBuildingsRequest $request)
    {
        $user = $request->user();
        $siteId = $this->resolveAuthorizedSiteId($request->validated('site_id'));

        if ($siteId === null) {
            return $this->showMessage('site_id is required when it cannot be derived from your current site.', 422);
        }

        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::BUILDINGS,
            ['site_id' => (int) $siteId],
            (int) $user->id
        );

        return $this->responseData(
            $this->queuedImportService->toAcceptedPayload($batch),
            202
        );
    }

    /**
     * Display a listing of buildings. Site-scoped by current_site_id for non-admin.
     */
    public function index()
    {
        $buildings = $this->buildingService->list(
            withRelations: ['site', 'zones'],
            withCountRelations: ['floors'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->getSiteScopeCallback()
        );

        return BuildingResource::collection($buildings);
    }

    /**
     * Store a newly created building. Non-admin: site_id from current_site_id.
     */
    public function store(StoreBuildingRequest $request)
    {
        $data = $request->validated();
        $this->setSiteIdForCreate($data);

        $building = $this->buildingService->create($data);

        return $this->responseResource(
            BuildingResource::make($building),
            ['message' => 'Building created successfully'],
            201
        );
    }

    /**
     * Display the specified building.
     */
    public function show(string $id)
    {
        $building = $this->buildingService->findFirst(['id' => $id], null, true);

        if (! $building) {
            return $this->showMessage('Building not found', 404);
        }

        $this->authorizeSiteAccessFor($building);

        $this->buildingService->loadRelations($building, ['site', 'zones']);

        return BuildingResource::make($building);
    }

    /**
     * List floors for a building (building must exist and belong to user's site).
     */
    public function floors(string $building)
    {
        $buildingModel = $this->buildingService->findFirst(['id' => $building], null, true);

        if (! $buildingModel) {
            return $this->showMessage('Building not found', 404);
        }

        $this->authorizeSiteAccessFor($buildingModel);

        $floors = $this->floorService->listForBuilding((int) $buildingModel->id);

        return FloorResource::collection($floors);
    }

    /**
     * List units for a building.
     * Query: floor_id (units on floor), building_level_only=1 (units without floor).
     */
    public function units(string $building)
    {
        $buildingModel = $this->buildingService->findFirst(['id' => $building], null, true);

        if (! $buildingModel) {
            return $this->showMessage('Building not found', 404);
        }

        $this->authorizeSiteAccessFor($buildingModel);

        $floorId = request()->filled('floor_id') ? (int) request('floor_id') : null;
        $buildingLevelOnly = request()->boolean('building_level_only');

        $units = $this->unitService->listForBuilding(
            (int) $buildingModel->id,
            $floorId,
            $buildingLevelOnly ? true : null
        );

        return UnitResource::collection($units);
    }

    /**
     * Update the specified building.
     */
    public function update(UpdateBuildingRequest $request, string $id)
    {
        $building = $this->buildingService->findFirst(['id' => $id], null, true);

        if (! $building) {
            return $this->showMessage('Building not found', 404);
        }

        $this->authorizeSiteAccessFor($building);

        $data = $request->validated();
        if (! request()->user()->isSuperAdminOrCompanyAdmin()) {
            unset($data['site_id']);
        }
        $this->authorizeDestinationSite($data);
        $building = $this->buildingService->update($building, $data);

        return $this->responseResource(
            BuildingResource::make($building),
            ['message' => 'Building updated successfully']
        );
    }

    /**
     * Remove the specified building.
     */
    public function destroy(string $id)
    {
        $building = $this->buildingService->findFirst(['id' => $id], null, true);

        if (! $building) {
            return $this->showMessage('Building not found', 404);
        }

        $this->authorizeSiteAccessFor($building);

        $this->buildingService->delete($building);

        return $this->showMessage('Building deleted successfully');
    }
}
