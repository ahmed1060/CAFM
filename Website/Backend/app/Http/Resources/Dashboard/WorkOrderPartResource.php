<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\PermissionEnum;
use App\Enums\WorkOrderPartStatusEnum as S;
use App\Enums\WorkOrderStatusEnum;
use App\Services\Industrial\WorkOrderPartService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One spare part on a work order. `can` says which buttons the signed-in user may press.
 */
class WorkOrderPartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $person = fn (string $relation) => $this->whenLoaded($relation, fn () => $this->{$relation}
            ? ['id' => $this->{$relation}->id, 'name' => $this->{$relation}->full_name]
            : null);

        return [
            'id' => $this->id,
            'work_order_id' => $this->work_order_id,
            'asset_id' => $this->asset_id,
            'asset' => $this->whenLoaded('asset', fn () => $this->asset ? [
                'id' => $this->asset->id,
                'name' => $this->asset->getTranslations('name'),
                'serial_number' => $this->asset->serial_number,
            ] : null),
            'part_number' => $this->part_number,
            'description' => $this->description,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'quantity_used' => $this->quantity_used,
            'status' => $this->status,
            'status_label' => S::label((int) $this->status),
            'reason' => $this->reason,
            'po_number' => $this->po_number,
            'estimated_delivery' => $this->estimated_delivery,
            'decision_note' => $this->decision_note,
            'requested_by' => $person('requestedByUser'),
            'requested_at' => $this->requested_at?->toIso8601String(),
            'approved_by' => $person('approvedByUser'),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'issued_by' => $person('issuedByUser'),
            'issued_at' => $this->issued_at?->toIso8601String(),
            'used_by' => $person('usedByUser'),
            'used_at' => $this->used_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'can' => $this->actions($request),
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function actions(Request $request): array
    {
        $user = $request->user();
        $workOrder = $this->relationLoaded('workOrder') ? $this->workOrder : null;
        $approver = (bool) $user?->can(PermissionEnum::WORK_ORDER_PARTS_APPROVE);
        if (! $user || ! $workOrder || (int) $workOrder->status === WorkOrderStatusEnum::CLOSED) {
            return ['approve' => false, 'reject' => false, 'issue' => false, 'use' => false, 'cancel' => false, 'remove' => false];
        }

        $status = (int) $this->status;
        $worker = $user->can(PermissionEnum::WORK_ORDERS_EXECUTE)
            && app(WorkOrderPartService::class)->worksOn($workOrder, $user);

        return [
            'approve' => $approver && $status === S::REQUESTED,
            'reject' => $approver && $status === S::REQUESTED,
            'issue' => $approver && $status === S::APPROVED,
            'use' => $worker && $status === S::ISSUED,
            'cancel' => $status === S::REQUESTED && (int) $this->requested_by === (int) $user->id
                && $user->can(PermissionEnum::WORK_ORDERS_EXECUTE),
            // Recorded without a request: a mistake can be taken off (DELETE /spare-parts/{id}).
            'remove' => $worker && $status === S::USED && $this->requested_at === null,
        ];
    }
}
