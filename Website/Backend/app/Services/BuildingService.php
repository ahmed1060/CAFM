<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Unit;
use App\Models\Zone;
use App\Repositories\BuildingRepository;
use App\Repositories\UnitRepository;
use App\Repositories\ZoneRepository;
use Illuminate\Support\Facades\DB;

class BuildingService extends BaseService
{
    /**
     * Building service constructor.
     *
     * @param  \App\Repositories\BuildingRepository $buildingRepository
     */
    public function __construct(
        private BuildingRepository $buildingRepository,
        private FloorService $floorService
    ) {
        parent::__construct($buildingRepository);
    }

    /**
     * P1-33 (INT-13): moving a building to another site moves its units and zones with it,
     * in the same transaction. Work orders keep the site where the work was done.
     */
    public function update($model, array $data)
    {
        return DB::transaction(function () use ($model, $data) {
            $oldSiteId = $model->site_id !== null ? (int) $model->site_id : null;
            $building = parent::update($model, $data);
            $newSiteId = $building->site_id !== null ? (int) $building->site_id : null;

            if ($newSiteId !== $oldSiteId) {
                Unit::withTrashed()->where('building_id', $building->id)->update(['site_id' => $newSiteId]);
                Zone::withTrashed()->where('building_id', $building->id)->update(['site_id' => $newSiteId]);
                // Through the repositories too, so their cached lists are cleared.
                app(UnitRepository::class)->updateByListOfConditions(['building_id' => $building->id], ['site_id' => $newSiteId]);
                app(ZoneRepository::class)->updateByListOfConditions(['building_id' => $building->id], ['site_id' => $newSiteId]);
            }

            return $building;
        });
    }

    /**
     * Soft-delete a building and its floors, units, and zones.
     *
     * DB foreign keys do not cascade on soft deletes.
     */
    public function delete($model, bool $force_delete = false): void
    {
        $model->floors()->each(function ($floor) use ($force_delete) {
            $this->floorService->delete($floor, $force_delete);
        });

        $model->units()->whereNull('floor_id')->each(function (Unit $unit) use ($force_delete) {
            $force_delete ? $unit->forceDelete() : $unit->delete();
        });

        $model->zones()->each(function (Zone $zone) use ($force_delete) {
            $force_delete ? $zone->forceDelete() : $zone->delete();
        });

        parent::delete($model, $force_delete);
    }
}
