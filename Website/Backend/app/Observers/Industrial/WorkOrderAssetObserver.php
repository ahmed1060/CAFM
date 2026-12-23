<?php

namespace App\Observers\Industrial;

use App\Enums\WorkOrderStatusEnum;
use App\Models\WorkOrder;
use App\Services\Industrial\AssetMaintenanceState;
use App\Services\Industrial\RunningHoursSchedule;

/**
 * V7 / CAFM Industrial, S2 (CLS-09): keeps the asset's status and maintenance dates in step with
 * its work orders.
 *
 * Kept as a model observer, permanently (cleanup of Dec 23). Phase 1's state machine
 * (P1-25, WorkOrderTransitions) has many callers, and some changes that move an asset's status or
 * dates happen outside it (a new order, a deleted order, the asset changed on an order). The observer
 * catches every save in one place. AssetMaintenanceState acts on Industrial assets only, so
 * Facility assets are not touched (merge decision, Dec 22).
 */
class WorkOrderAssetObserver
{
    /** Fields whose change can move the asset's status or dates. */
    private const RELEVANT = [
        'asset_id', 'status', 'completed_at', 'closed_at', 'ppm_due_date', 'work_order_type', 'deleted_at',
    ];

    public function __construct(
        private AssetMaintenanceState $state,
        private RunningHoursSchedule $runningHours
    ) {
    }

    public function saved(WorkOrder $workOrder): void
    {
        if (! $workOrder->wasRecentlyCreated && ! $workOrder->wasChanged(self::RELEVANT)) {
            return;
        }

        $this->refreshAssets($workOrder);

        // S4: a finished PPM of a machine-schedule plan starts that machine's next count.
        if ($workOrder->wasChanged('status') && (int) $workOrder->status === WorkOrderStatusEnum::CLOSED && $workOrder->ppm_plan_id) {
            $this->runningHours->onPpmClosed($workOrder);
        }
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
