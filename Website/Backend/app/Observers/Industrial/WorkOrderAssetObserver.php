<?php

namespace App\Observers\Industrial;

use App\Models\WorkOrder;
use App\Services\Industrial\AssetMaintenanceState;

/**
 * V7 / CAFM Industrial, S2 (CLS-09): keeps the asset's status and maintenance dates in step with
 * its work orders.
 *
 * V7-TEMP(P1-25): a model observer catches every status change wherever it happens today. When
 * Phase 1's work-order state machine (P1-25) is merged in, its transitions call
 * AssetMaintenanceState::refresh() and this observer goes.
 */
class WorkOrderAssetObserver
{
    /** Fields whose change can move the asset's status or dates. */
    private const RELEVANT = [
        'asset_id', 'status', 'completed_at', 'closed_at', 'ppm_due_date', 'work_order_type', 'deleted_at',
    ];

    public function __construct(private AssetMaintenanceState $state)
    {
    }

    public function saved(WorkOrder $workOrder): void
    {
        if (! $workOrder->wasRecentlyCreated && ! $workOrder->wasChanged(self::RELEVANT)) {
            return;
        }

        $this->refreshAssets($workOrder);
    }

    public function deleted(WorkOrder $workOrder): void
    {
        $this->refreshAssets($workOrder);
    }

    public function restored(WorkOrder $workOrder): void
    {
        $this->refreshAssets($workOrder);
    }

    private function refreshAssets(WorkOrder $workOrder): void
    {
        $ids = array_unique(array_filter([
            $workOrder->asset_id,
            $workOrder->wasChanged('asset_id') ? $workOrder->getOriginal('asset_id') : null,
        ]));

        foreach ($ids as $id) {
            $this->state->refresh((int) $id);
        }
    }
}
