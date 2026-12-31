<?php

namespace App\Http\Controllers\Dashboard\Floors;

use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Exports\FloorTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Floors\ImportFloorsRequest;
use App\Http\Requests\Dashboard\Floors\StoreFloorRequest;
use App\Http\Requests\Dashboard\Floors\UpdateFloorRequest;
use App\Http\Resources\Dashboard\FloorResource;
use App\Http\Resources\Dashboard\UnitResource;
use App\Services\BuildingService;
use App\Services\FloorService;
use App\Services\QueuedImportService;
use App\Services\UnitService;
use App\Traits\HandlesSiteScoping;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FloorController extends Controller
{
    use HandlesSiteScoping;

    public function __construct(
        private FloorService $floorService,
        private BuildingService $buildingService,
        private UnitService $unitService,
        private FloorTemplateExport $floorTemplateExport,
        private QueuedImportService $queuedImportService
    ) {
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_LIST)->only(['index', 'show']);
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_LIST.'|'.PermissionEnum::CORRECTIVE_VIEW_LIST)->only('units');
        $this->middleware('permission:'.PermissionEnum::SITES_EDIT)->except(['index', 'show', 'units']);
        $this->middleware('permission:'.PermissionEnum::SITES_DELETE_LOCATIONS)->only('destroy');
        $this->middleware('current.site')->only(['index', 'store', 'downloadTemplate', 'import']);
    }

    /**
     * Download Excel template for bulk floor import.
     * Optional query: site_id — limits Buildings reference sheet.
     */
    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $siteId = $this->resolveSiteIdForImport($request);

        $path = $this->floorTemplateExport->build(array_filter([
            'site_id' => $siteId,
        ]));
        $filename = 'floors_template_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Import floors from template. Optional site_id in form validates buildings belong to site.
     */
    public function import(ImportFloorsRequest $request)
    {
        $user = $request->user();
        $siteId = $this->resolveAuthorizedSiteId($request->validated('site_id'));

        $options = array_filter(['site_id' => $siteId !== null ? (int) $siteId : null]);

        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::FLOORS,
            $options,
            (int) $user->id
        );

        return $this->responseData(
            $this->queuedImportService->toAcceptedPayload($batch),
            202
        );
    }

    private function resolveSiteIdForImport(Request $request): ?int
    {
        return $this->resolveAuthorizedSiteId($request->filled('site_id') ? $request->integer('site_id') : null);
    }

    /**
     * Display a listing of floors, scoped by building->site.
     */
    public function index()
    {
        $user = request()->user();

        $floors = $this->floorService->list(
            withRelations: ['building'],
            withCountRelations: ['units'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: function (Builder $query) use ($user) {
                $query->whereHas('building');

                if ($user->isSuperAdmin()) {
                    if (request()->filled('site_id')) {
                        $query->whereHas('building', fn (Builder $b) => $b->where('site_id', (int) request('site_id')));
                    }

                    return;
                }

                if ($user->isCompanyAdmin()) {
                    if (request()->filled('site_id')) {
                        \Illuminate\Support\Facades\Gate::authorize('access-site', (int) request('site_id'));
                        $query->whereHas('building', fn (Builder $b) => $b->where('site_id', (int) request('site_id')));

                        return;
                    }

                    $allowedSiteIds = $user->getAllowedSiteIds();
                    if (is_array($allowedSiteIds) && $allowedSiteIds !== []) {
                        $query->whereHas('building', fn (Builder $b) => $b->whereIn('site_id', $allowedSiteIds));
                    } elseif ($user->current_site_id !== null) {
                        $query->whereHas('building', fn (Builder $b) => $b->where('site_id', $user->current_site_id));
                    }

                    return;
                }

                $allowedSiteIds = $user->getAllowedSiteIds() ?? [];
                if (is_array($allowedSiteIds) && count($allowedSiteIds) > 1) {
                    $query->whereHas('building', fn (Builder $b) => $b->whereIn('site_id', $allowedSiteIds));
                } else {
                    $query->whereHas('building', fn (Builder $b) => $b->where('site_id', $user->current_site_id));
                }
            },
        );

        return FloorResource::collection($floors);
    }

    public function store(StoreFloorRequest $request)
    {
        $data = $request->validated();

        $building = $this->buildingService->findFirst(['id' => $data['building_id']], null, true);
        if (! $building) {
            return $this->showMessage('Building not found', 404);
        }

        $this->authorizeSiteAccessFor($building);

        $floor = $this->floorService->create($data);
        $this->floorService->loadRelations($floor, ['building']);

        return $this->responseResource(
            FloorResource::make($floor),
            ['message' => 'Floor created successfully'],
            201
        );
    }

    /**
     * List units on this floor.
     */
    public function units(string $floor)
    {
        $floor = $this->floorService->findFirst(['id' => $floor], null, true);
        if (! $floor) {
            return $this->showMessage('Floor not found', 404);
        }

        $this->authorizeSiteAccessFor($floor);

        $units = $this->unitService->listForFloor((int) $floor->id);

        return UnitResource::collection($units);
    }

    public function show(string $id)
    {
        $floor = $this->floorService->findFirst(['id' => $id], null, true);
        if (! $floor) {
            return $this->showMessage('Floor not found', 404);
        }

        $this->authorizeSiteAccessFor($floor);
        $this->floorService->loadRelations($floor, ['building']);

        return FloorResource::make($floor);
    }

    public function update(UpdateFloorRequest $request, string $id)
    {
        $floor = $this->floorService->findFirst(['id' => $id], null, true);
        if (! $floor) {
            return $this->showMessage('Floor not found', 404);
        }

        $this->authorizeSiteAccessFor($floor);

        $data = $request->validated();
        if (array_key_exists('building_id', $data)) {
            $newBuilding = $this->buildingService->findFirst(['id' => $data['building_id']], null, true);
            if (! $newBuilding) {
                return $this->showMessage('Building not found', 404);
            }
            $this->authorizeSiteAccessFor($newBuilding);
        }

        $floor = $this->floorService->update($floor, $data);
        $this->floorService->loadRelations($floor, ['building']);

        return $this->responseResource(
            FloorResource::make($floor),
            ['message' => 'Floor updated successfully']
        );
    }

    public function destroy(string $id)
    {
        $floor = $this->floorService->findFirst(['id' => $id], null, true);
        if (! $floor) {
            return $this->showMessage('Floor not found', 404);
        }

        $this->authorizeSiteAccessFor($floor);
        $this->floorService->delete($floor);

        return $this->showMessage('Floor deleted successfully');
    }
}
