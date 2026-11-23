<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Unit;
use App\Models\Zone;
use App\Repositories\BuildingRepository;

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
