<?php

namespace App\Http\Controllers\Dashboard\Units;

use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Exports\UnitTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Units\ImportUnitsRequest;
use App\Http\Requests\Dashboard\Units\StoreUnitRequest;
use App\Http\Requests\Dashboard\Units\UpdateUnitRequest;
use App\Http\Resources\Dashboard\UnitResource;
use App\Services\BuildingService;
use App\Services\QueuedImportService;
use App\Services\UnitService;
use App\Traits\HandlesSiteScoping;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UnitController extends Controller
{
    use HandlesSiteScoping;

    public function __construct(
        private UnitService $unitService,
        private BuildingService $buildingService,
        private UnitTemplateExport $unitTemplateExport,
        private QueuedImportService $queuedImportService
    ) {
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_LIST)->only(['index', 'show']);
        $this->middleware('permission:'.PermissionEnum::SITES_EDIT)->except(['index', 'show']);
        $this->middleware('current.site')->only(['index', 'store', 'downloadTemplate', 'import']);
    }

    /**
     * Download Excel template for bulk unit import.
     * Optional query: site_id — limits Buildings/Floors reference sheets.
     */
    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $siteId = $this->resolveSiteIdForImport($request);

        $path = $this->unitTemplateExport->build(array_filter([
            'site_id' => $siteId,
        ]));
        $filename = 'units_template_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Import units from template. Optional site_id in form.
     */
    public function import(ImportUnitsRequest $request)
    {
        $user = $request->user();
        $siteId = $this->resolveAuthorizedSiteId($request->validated('site_id'));

        $options = array_filter(['site_id' => $siteId !== null ? (int) $siteId : null]);

        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::UNITS,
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
     * List units. Filter: building_id, floor_id, building_level_only (units with no floor).
     */
    public function index()
    {
        $buildingId = request()->filled('building_id') ? (int) request('building_id') : null;
        $floorId = request()->filled('floor_id') ? (int) request('floor_id') : null;
        $buildingLevelOnly = request()->boolean('building_level_only');

        $units = $this->unitService->list(
            withRelations: ['site', 'building', 'floor'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->mergeWithSiteScopeCallback(function (Builder $query) use ($buildingId, $floorId, $buildingLevelOnly) {
                if ($buildingId !== null) {
                    $query->where('building_id', $buildingId);
                }

                if ($floorId !== null) {
                    $query->where('floor_id', $floorId);
                } elseif ($buildingLevelOnly) {
                    $query->whereNull('floor_id');
                }
            }),
        );

        return UnitResource::collection($units);
    }

    public function store(StoreUnitRequest $request)
    {
        $data = $request->validated();
        $this->setSiteIdForCreate($data);

        $building = $this->buildingService->findFirst(['id' => $data['building_id']], null, true);
        if (! $building) {
            return $this->showMessage('Building not found', 404);
        }

        $this->authorizeSiteAccessFor($building);

        if (empty($data['site_id'])) {
            $data['site_id'] = $building->site_id;
        } elseif ((int) $data['site_id'] !== (int) $building->site_id) {
            return $this->showMessage('Site does not match the selected building.', 422);
        }

        $unit = $this->unitService->create($data);
        $this->unitService->loadRelations($unit, ['site', 'building', 'floor']);

        return $this->responseResource(
            UnitResource::make($unit),
            ['message' => 'Unit created successfully'],
            201
        );
    }

    public function show(string $id)
    {
        $unit = $this->unitService->findFirst(['id' => $id], null, true);
        if (! $unit) {
            return $this->showMessage('Unit not found', 404);
        }

        $this->authorizeSiteAccessFor($unit);
        $this->unitService->loadRelations($unit, ['site', 'building', 'floor']);

        return UnitResource::make($unit);
    }

    public function update(UpdateUnitRequest $request, string $id)
    {
        $unit = $this->unitService->findFirst(['id' => $id], null, true);
        if (! $unit) {
            return $this->showMessage('Unit not found', 404);
        }

        $this->authorizeSiteAccessFor($unit);

        $data = $request->validated();
        if (! request()->user()->isSuperAdminOrCompanyAdmin()) {
            unset($data['site_id']);
        }
        $this->authorizeDestinationSite($data);

        if (array_key_exists('building_id', $data)) {
            $building = $this->buildingService->findFirst(['id' => $data['building_id']], null, true);
            if (! $building) {
                return $this->showMessage('Building not found', 404);
            }
            $this->authorizeSiteAccessFor($building);
            $data['site_id'] = $data['site_id'] ?? $building->site_id;
        }

        $unit = $this->unitService->update($unit, $data);
        $this->unitService->loadRelations($unit, ['site', 'building', 'floor']);

        return $this->responseResource(
            UnitResource::make($unit),
            ['message' => 'Unit updated successfully']
        );
    }

    public function destroy(string $id)
    {
        $unit = $this->unitService->findFirst(['id' => $id], null, true);
        if (! $unit) {
            return $this->showMessage('Unit not found', 404);
        }

        $this->authorizeSiteAccessFor($unit);
        $this->unitService->delete($unit);

        return $this->showMessage('Unit deleted successfully');
    }
}
