<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Single entry in asset maintenance log (PPM + corrective work orders).
 */
class AssetMaintenanceLogWorkOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusLabels = WorkOrderStatusEnum::labels();
        $technicianName = $this->assignedTo?->name
            ?? $this->assignment?->assignedToUser?->name;

        $occurredAt = $this->completed_at
            ?? $this->closed_at
            ?? $this->updated_at
            ?? $this->created_at;

        return [
            'id' => $this->id,
            'wo_number' => $this->wo_number,
            'status' => $this->status,
            'status_label' => $statusLabels[(int) $this->status] ?? null,
            'work_order_type' => $this->work_order_type,
            'work_order_type_label' => (int) $this->work_order_type === WorkOrderTypeEnum::PPM ? 'PPM' : 'Corrective',
            'occurred_at' => $occurredAt?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'technician_name' => $technicianName,
            'description' => $this->description,
            'spare_parts' => $this->whenLoaded(
                'workOrderSpareParts',
                fn () => $this->workOrderSpareParts->map(fn ($row) => [
                    'id' => $row->id,
                    'part_name' => $row->part_name,
                    'quantity' => $row->legacyQuantity(),
                    'po_number' => $row->po_number,
                    'status' => $row->status,
                    'date_added' => ApiTime::of($row->created_at),
                ])
            ),
        ];
    }
}
