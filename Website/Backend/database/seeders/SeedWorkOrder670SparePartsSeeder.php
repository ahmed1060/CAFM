<?php

namespace Database\Seeders;

use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPartStatusEnum;
use App\Models\Asset;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use Carbon\Carbon;

class SeedWorkOrder670SparePartsSeeder extends DemoSeeder
{
    private const WORK_ORDER_ID = 670;

    private const ASSET_ID = 670;

    /**
     * Seed spare parts usage and spare parts requests for work order 670 (asset 670).
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $workOrder = WorkOrder::find(self::WORK_ORDER_ID);
        if (! $workOrder) {
            $this->command->warn('Work order '.self::WORK_ORDER_ID.' not found. Skipping spare parts seed.');

            return;
        }

        $asset = Asset::find(self::ASSET_ID);
        if (! $asset) {
            $this->command->warn('Asset '.self::ASSET_ID.' not found. Skipping spare parts seed.');

            return;
        }

        $partName = $asset->getTranslation('name', 'en')
            ?: $asset->getTranslation('name', 'ar')
            ?: ($asset->model ? "{$asset->manufacturer} {$asset->model}" : 'Replacement part');

        $requestedBy = $workOrder->assigned_to
            ?? User::whereHas('roles', fn ($q) => $q->where('name', UserRoleEnum::TECHNICIAN))->first()?->id
            ?? User::first()?->id;

        $requestedAt = Carbon::parse('2026-02-08 13:30:00');

        WorkOrderPart::updateOrCreate(
            [
                'work_order_id' => $workOrder->id,
                'description' => $partName,
                'status' => WorkOrderPartStatusEnum::REQUESTED,
            ],
            [
                'quantity' => 1,
                'reason' => 'Part required to complete work order maintenance.',
                'estimated_delivery' => '5 days',
                'requested_by' => $requestedBy,
                'requested_at' => $requestedAt,
            ]
        );

        WorkOrderPart::updateOrCreate(
            [
                'work_order_id' => $workOrder->id,
                'asset_id' => $asset->id,
                'description' => $partName,
                'status' => WorkOrderPartStatusEnum::USED,
            ],
            [
                'quantity' => 1,
                'quantity_used' => 1,
                'po_number' => 'PO-2026-0670',
            ]
        );

        $this->command->info('Seeded spare parts request and used spare part for work order '.self::WORK_ORDER_ID.' (asset '.self::ASSET_ID.').');
    }
}
