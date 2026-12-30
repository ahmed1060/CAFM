<?php

namespace App\Services\Industrial;

use App\Enums\SystemLogAction;
use App\Enums\WorkOrderPartStatusEnum as S;
use App\Enums\WorkOrderStatusEnum;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Policies\WorkOrderPolicy;
use App\Services\SystemLogService;
use App\Support\WorkOrderExecution;
use App\Support\WorkOrderNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every rule of a spare part on a work order, corrective or PPM, lives here (CC-46).
 *
 *   request  -> requested      who may execute the work order
 *   approve  -> approved       work_order_parts.approve (checked by the route)
 *   reject   -> rejected       work_order_parts.approve, with a note
 *   issue    -> issued         work_order_parts.approve
 *   use      -> used           who may execute the work order
 *   cancel   -> cancelled      the requester, before approval
 *   direct use                 a part fitted without a request is recorded straight as used
 *
 * The moves are checked here, permanently: the state machine (WorkOrderTransitions) is for work
 * orders, not their parts. The class keeps the place and name it has on facility-industrial, which
 * adds the machine's parts list and the stock to it.
 */
class WorkOrderPartService
{
    public function __construct(private SystemLogService $systemLog, private WorkOrderExecution $execution)
    {
    }

    /**
     * Add a part to a work order: a request, or (Q4) a part already fitted.
     *
     * @param  array<string, mixed>  $data  part_number, description, quantity, unit, reason,
     *                                      estimated_delivery, po_number
     */
    public function add(WorkOrder $workOrder, User $user, array $data, bool $alreadyUsed = false): WorkOrderPart
    {
        $this->assertOpen($workOrder);
        $this->execution->authorize(request(), $workOrder);

        $now = now();
        $row = [
            'work_order_id' => $workOrder->id,
            'asset_id' => $workOrder->asset_id,
            'part_number' => $data['part_number'] ?? null,
            'description' => $data['description'],
            'unit' => $data['unit'] ?? 'pcs',
            'quantity' => $data['quantity'],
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
        if (! $alreadyUsed) {
            WorkOrderNotifier::sparePartsRequested($workOrder, $part, (int) $user->id);
        }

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
        $this->execution->authorize(request(), $part->workOrder);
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

    /** The same rule as the rest of the work order: the assignee, or who may act on their behalf. */
    public function worksOn(WorkOrder $workOrder, User $user): bool
    {
        return (new WorkOrderPolicy())->execute($user, $workOrder);
    }

    public function assertOpen(WorkOrder $workOrder): void
    {
        if ((int) $workOrder->status === WorkOrderStatusEnum::CLOSED) {
            abort(422, 'The work order is closed: its spare parts can no longer change.');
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
                abort(422, 'This part has already moved to another step. Refresh the page to see it.');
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
