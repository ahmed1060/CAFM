<?php

namespace App\Repositories;

use App\Models\WorkOrder;

class WorkOrderRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return WorkOrder::class;
    }
}
