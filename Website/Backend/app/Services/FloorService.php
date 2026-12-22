<?php

namespace App\Services;

use App\Models\Unit;
use App\Repositories\FloorRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class FloorService extends BaseService
{
    public function __construct(
        private FloorRepository $floorRepository
    ) {
        parent::__construct($floorRepository);
    }

    /**
     * List floors for a building, ordered by id ascending.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, \App\Models\Floor>|\Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function listForBuilding(int $buildingId): Collection|LengthAwarePaginator
    {
        return $this->list(
            withRelations: ['building'],
            // P1-40 (PERF-FE-03): send each floor's unit count, so the web site tree stops
            // asking for every floor's units just to show a number.
            withCountRelations: ['units'],
            orderBy: 'id',
            orderType: 'asc',
            enableDefaultSort: true,
            callback: function ($query) use ($buildingId) {
                $query->where('building_id', $buildingId);
            }
        );
    }

    /**
     * Soft-delete a floor and all units on that floor.
     *
     * DB foreign keys do not cascade on soft deletes; units.floor_id is nullOnDelete() even on hard delete.
     */
    public function delete($model, bool $force_delete = false): void
    {
        $model->units()->each(function (Unit $unit) use ($force_delete) {
            $force_delete ? $unit->forceDelete() : $unit->delete();
        });

        parent::delete($model, $force_delete);
    }
}
