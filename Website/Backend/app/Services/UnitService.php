<?php

namespace App\Services;

use App\Repositories\UnitRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class UnitService extends BaseService
{
    public function __construct(
        private UnitRepository $unitRepository
    ) {
        parent::__construct($unitRepository);
    }

    /**
     * List units for a building, optionally scoped to a floor or building-level only.
     *
     * @return Collection<int, \App\Models\Unit>|LengthAwarePaginator
     */
    public function listForBuilding(
        int $buildingId,
        ?int $floorId = null,
        ?bool $buildingLevelOnly = null
    ): Collection|LengthAwarePaginator {
        return $this->list(
            withRelations: ['site', 'building', 'floor'],
            orderBy: 'id',
            orderType: 'asc',
            enableDefaultSort: true,
            callback: function (Builder $query) use ($buildingId, $floorId, $buildingLevelOnly) {
                $query->where('building_id', $buildingId);

                if ($floorId !== null) {
                    $query->where('floor_id', $floorId);

                    return;
                }

                if ($buildingLevelOnly === true) {
                    $query->whereNull('floor_id');
                }
            }
        );
    }

    /**
     * @return Collection<int, \App\Models\Unit>|LengthAwarePaginator
     */
    public function listForFloor(int $floorId): Collection|LengthAwarePaginator
    {
        return $this->list(
            withRelations: ['site', 'building', 'floor'],
            orderBy: 'id',
            orderType: 'asc',
            enableDefaultSort: true,
            callback: function (Builder $query) use ($floorId) {
                $query->where('floor_id', $floorId);
            }
        );
    }
}
