<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\StockMovementTypeEnum;
use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Warehouse (step 5.1): one line of a part's stock history. */
class SparePartMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $workOrder = $this->workOrderPart?->workOrder;

        return [
            'id' => $this->id,
            'type' => $this->type,
            'type_label' => StockMovementTypeEnum::label($this->type),
            'quantity' => $this->quantity,
            'balance_after' => $this->balance_after,
            'reference' => $this->reference,
            'reason' => $this->reason,
            'work_order' => $workOrder ? [
                'id' => $workOrder->id,
                'wo_number' => $workOrder->wo_number,
                'work_order_type' => $workOrder->work_order_type,
            ] : null,
            'created_by' => $this->createdByUser ? ['id' => $this->createdByUser->id, 'name' => $this->createdByUser->full_name] : null,
            'created_at' => ApiTime::of($this->created_at),
        ];
    }
}
