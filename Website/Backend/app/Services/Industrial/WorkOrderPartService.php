<?php

namespace App\Services\Industrial;

use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPartStatusEnum as S;
use App\Enums\WorkOrderStatusEnum;
use App\Models\Asset;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Services\SystemLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * V7 / CAFM Industrial, S3 (fix plan 2.D, decisions Q1-Q4 of docs/v7/S3-spare-parts.md):
 * every rule of a spare part on a work order lives here.
 *
 *   request  -> requested      the assigned technician or staff
 *   approve  -> approved       work_order_parts.approve (checked by the route)
 *   reject   -> rejected       work_order_parts.approve, with a note
 *   issue    -> issued         work_order_parts.approve
 *                              V7-TEMP(store-keeper): the store keeper issues once the warehouse module exists
 *   use      -> used           the assigned technician or staff
 *   cancel   -> cancelled      the requester, before approval
 *   direct use (Q4)            a part fitted without a request is recorded straight as used
 *
 * The moves are checked here, permanently: Phase 1's state machine (WorkOrderTransitions) is for
 * work orders, not their parts (cleanup of Dec 23).
 */
class WorkOrderPartService
{
    public function __construct(private SystemLogService $systemLog)
    {
    }

    /**
     * Add a part to a work order: a request, or (Q4) a part already fitted.
     *
     * @param  array<string, mixed>  $data  part_number, description, quantity, unit, reason,
     *                                      estimated_delivery, po_number, asset_id
     */
    public function add(WorkOrder $workOrder, User $user, array $data, bool $alreadyUsed = false): WorkOrderPart
    {
        $this->assertOpen($workOrder);
        $this->assertWorksOn($workOrder, $user);

        $now = now();
        $row = [
            'work_order_id' => $workOrder->id,
            'asset_id' => $this->assetFor($workOrder, $data['asset_id'] ?? null),
            'part_number' => $data['part_number'] ?? null,
            'description' => $data['description'],
            'quantity' => $data['quantity'],
            'unit' => $data['unit'] ?? 'pcs',
            'reason' => $data['reason'] ?? null,
            'estimated_delivery' => $data['estimated_delivery'] ?? null,
            'po_number' => $data['po_number'] ?? null,
        ];
        if ($alreadyUsed) {
            $row += ['status' => S::USED, 'quantity_used' => $data['quantity'], 'used_by' => $user->id, 'used_at' => $now];
        } else {
            $row += ['status' => S::REQUESTED, 'requested_by' => $user->id, 'requested_at' => $now];
        }

        $part = WorkOrderPart::create($row);
        $this->log($workOrder, $part, null, 'added');

        return $part;
    }

    public function approve(WorkOrderPart $part, User $user, ?string $note = null): WorkOrderPart
    {
        return $this->move($part, [S::REQUESTED], S::APPROVED, [
            'approved_by' => $user->id,
            'approved_at' => now(),
            'decision_note' => $this->clean($note),
        ]);
    }

    public function reject(WorkOrderPart $part, User $user, string $note): WorkOrderPart
    {
        return $this->move($part, [S::REQUESTED], S::REJECTED, [
            'approved_by' => $user->id,
            'approved_at' => now(),
            'decision_note' => $this->clean($note),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data  po_number, estimated_delivery
     */
    public function issue(WorkOrderPart $part, User $user, array $data = []): WorkOrderPart
    {
        $fields = ['issued_by' => $user->id, 'issued_at' => now()];
        foreach (['po_number', 'estimated_delivery'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '') {
                $fields[$key] = $data[$key];
            }
        }

        return $this->move($part, [S::APPROVED], S::ISSUED, $fields);
    }

    public function use(WorkOrderPart $part, User $user, ?float $quantityUsed = null): WorkOrderPart
    {
        $this->assertWorksOn($part->workOrder, $user);
        $quantityUsed ??= (float) $part->quantity;
        if ($quantityUsed <= 0 || $quantityUsed > (float) $part->quantity) {
            throw ValidationException::withMessages([
                'quantity_used' => 'The quantity used must be more than 0 and not more than the quantity issued.',
            ]);
        }

        return $this->move($part, [S::ISSUED], S::USED, [
            'quantity_used' => $quantityUsed,
            'used_by' => $user->id,
            'used_at' => now(),
        ]);
    }

    public function cancel(WorkOrderPart $part, User $user): WorkOrderPart
    {
        if ((int) $part->requested_by !== (int) $user->id) {
            abort(403, 'Only the person who requested this part can cancel it.');
        }

        return $this->move($part, [S::REQUESTED], S::CANCELLED, []);
    }

    /** Staff, or the technician the work order is assigned to. */
    public function worksOn(WorkOrder $workOrder, User $user): bool
    {
        if ($user->hasAnyRole([UserRoleEnum::SUPER_ADMIN, UserRoleEnum::ADMIN, UserRoleEnum::SITE_MANAGER, UserRoleEnum::SUPERVISOR])) {
            return true;
        }

        $workOrder->loadMissing('assignment');

        return (int) $workOrder->assigned_to === (int) $user->id
            || (int) ($workOrder->assignment?->assigned_to) === (int) $user->id;
    }

    public function assertOpen(WorkOrder $workOrder): void
    {
        if ((int) $workOrder->status === WorkOrderStatusEnum::CLOSED) {
            abort(422, 'The work order is closed: its spare parts can no longer change.');
        }
    }

    /**
     * The part's asset: the work order's machine by default, or one of its units or components.
     */
    public function assetFor(WorkOrder $workOrder, mixed $assetId): ?int
    {
        if ($assetId === null || $assetId === '') {
            return $workOrder->asset_id ? (int) $workOrder->asset_id : null;
        }

        $assetId = (int) $assetId;
        if ($workOrder->asset_id && $assetId === (int) $workOrder->asset_id) {
            return $assetId;
        }

        $asset = Asset::query()->find($assetId);
        $cursor = $asset;
        for ($depth = 0; $cursor && $workOrder->asset_id && $depth < 5; $depth++) {
            if ((int) $cursor->parent_id === (int) $workOrder->asset_id) {
                return $assetId;
            }
            $cursor = $cursor->parent_id ? Asset::query()->find($cursor->parent_id) : null;
        }

        throw ValidationException::withMessages([
            'asset_id' => 'The part must belong to the work order\'s machine or to one of its units or components.',
        ]);
    }

    private function assertWorksOn(WorkOrder $workOrder, User $user): void
    {
        if (! $this->worksOn($workOrder, $user)) {
            abort(403, 'Only staff or the technician assigned to this work order can do this.');
        }
    }

    /**
     * @param  list<int>  $from
     * @param  array<string, mixed>  $fields
     */
    private function move(WorkOrderPart $part, array $from, int $to, array $fields): WorkOrderPart
    {
        $workOrder = $part->workOrder;
        $this->assertOpen($workOrder);

        $before = null;
        $part = DB::transaction(function () use ($part, $from, $to, $fields, &$before) {
            /** @var WorkOrderPart $locked */
            $locked = WorkOrderPart::query()->lockForUpdate()->findOrFail($part->id);
            $before = (int) $locked->status;
            if (! in_array($before, $from, true)) {
                abort(422, sprintf(
                    'This part is %s: it cannot be marked %s.',
                    strtolower(S::label($before)),
                    strtolower(S::label($to))
                ));
            }
            $locked->update($fields + ['status' => $to]);

            return $locked;
        });

        $this->log($workOrder, $part, $before, 'status_changed');

        return $part;
    }

    private function log(WorkOrder $workOrder, WorkOrderPart $part, ?int $from, string $event): void
    {
        $this->systemLog->recordForSubject(
            $event === 'added' ? SystemLogAction::WORK_ORDER_PART_ADDED : SystemLogAction::WORK_ORDER_PART_STATUS_CHANGED,
            $workOrder,
            $from === null ? null : ['status' => S::label($from)],
            ['status' => S::label((int) $part->status)],
            [
                'work_order_part_id' => $part->id,
                'part_number' => $part->part_number,
                'description' => $part->description,
                'quantity' => $part->quantity,
                'unit' => $part->unit,
                'quantity_used' => $part->quantity_used,
                'decision_note' => $part->decision_note,
            ]
        );
    }

    private function clean(?string $text): ?string
    {
        $text = $text !== null ? trim($text) : '';

        return $text === '' ? null : mb_substr($text, 0, 255);
    }
}
