<?php

namespace App\Services\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\PermissionEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPartStatusEnum as S;
use App\Enums\WorkOrderStatusEnum;
use App\Models\Asset;
use App\Models\AssetSparePart;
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
 *   approve  -> approved       work_order_parts.approve (checked by the route); keeps the quantity in the stock
 *   reject   -> rejected       work_order_parts.approve, with a note. A catalog part can also be rejected
 *                              after it was approved, which frees what was kept for it
 *   issue    -> issued         the site's store keeper, or the approver where there is none (StoreKeepers);
 *                              takes the quantity out of the site's stock
 *   use      -> used           the assigned technician or staff
 *   cancel   -> cancelled      the requester, before approval
 *   return                     work_order_parts.approve: what was issued and not used is back on the shelf
 *   direct use (Q4)            a part fitted without a request is recorded straight as used
 *
 * Industrial work orders (owner, Dec 23): the part is picked from the machine's parts list
 * (asset_spare_part_id); its number and description come from the catalog. Facility work orders
 * keep free text, unchanged, and have no stock. The stock itself is StockService's.
 *
 * The moves are checked here, permanently: Phase 1's state machine (WorkOrderTransitions) is for
 * work orders, not their parts (cleanup of Dec 23).
 */
class WorkOrderPartService
{
    public function __construct(
        private SystemLogService $systemLog,
        private SparePartCatalogService $catalog,
        private StockService $stock,
        private StoreKeepers $keepers,
    ) {
    }

    /**
     * Industrial work order: its machine is Industrial, or, with no machine, its request is
     * Industrial. A part's domain is its work order's (owner, Dec 23).
     */
    public function isIndustrial(WorkOrder $workOrder): bool
    {
        if ($workOrder->asset_id) {
            $workOrder->loadMissing('asset');

            return (int) $workOrder->asset?->asset_domain === AssetDomainEnum::INDUSTRIAL;
        }

        return (int) $workOrder->request_domain === AssetDomainEnum::INDUSTRIAL;
    }

    /** The older spare-part endpoints take free text, so they are for Facility work orders only. */
    public function assertNotIndustrial(WorkOrder $workOrder): void
    {
        if ($this->isIndustrial($workOrder)) {
            abort(422, 'Spare parts on an Industrial work order are picked from the machine\'s parts list.');
        }
    }

    /**
     * The parts that may be put on this work order: the machine's list, with its units and components.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, AssetSparePart>
     */
    public function optionsFor(WorkOrder $workOrder, ?string $search = null, int $perPage = 25): ?\Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $workOrder->loadMissing('asset');
        if (! $this->isIndustrial($workOrder) || ! $workOrder->asset) {
            return null;
        }

        return $this->catalog->pageFor($workOrder->asset, $search, $perPage);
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
            ...$this->isIndustrial($workOrder) ? $this->fromPartsList($workOrder, $data) : [
                'asset_id' => $this->assetFor($workOrder, $data['asset_id'] ?? null),
                'part_number' => $data['part_number'] ?? null,
                'description' => $data['description'] ?? null,
                'unit' => $data['unit'] ?? 'pcs',
            ],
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

        $part = DB::transaction(function () use ($row, $workOrder, $user, $alreadyUsed) {
            $part = WorkOrderPart::create($row);
            if ($alreadyUsed) {
                $this->stock->takeWithoutRequest($part, $workOrder, $user->id);
            }

            return $part;
        });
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
        $from = $part->spare_part_id === null ? [S::REQUESTED] : [S::REQUESTED, S::APPROVED];

        return $this->move($part, $from, S::REJECTED, [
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
        $this->assertHandsOut($part, $user);
        $fields = ['issued_by' => $user->id, 'issued_at' => now()];
        foreach (['po_number', 'estimated_delivery'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '') {
                $fields[$key] = $data[$key];
            }
        }

        return $this->move(
            $part,
            [S::APPROVED],
            S::ISSUED,
            $fields,
            fn (WorkOrderPart $locked) => $this->stock->issue($locked, $part->workOrder, $user->id),
        );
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

    /**
     * What came back to the shelf of a part issued from the stock: the rest of a used part, or an
     * issued part nobody used, which is then cancelled. Confirmed once; 0 = nothing came back. The
     * part often comes back after the work order is closed, so a closed one is not refused.
     */
    public function giveBack(WorkOrderPart $part, User $user, ?float $quantity = null): WorkOrderPart
    {
        $this->assertHandsOut($part, $user);
        $workOrder = $part->workOrder;
        $before = null;
        $part = DB::transaction(function () use ($part, $workOrder, $user, $quantity, &$before) {
            /** @var WorkOrderPart $locked */
            $locked = WorkOrderPart::query()->withStockUse()->lockForUpdate()->findOrFail($part->id);
            $before = (int) $locked->status;
            $most = $locked->returnable();
            if ($most <= 0) {
                abort(422, 'Nothing of this part is waiting to come back to the stock.');
            }
            $quantity = round($quantity ?? $most, 2);
            if ($quantity < 0 || $quantity > $most) {
                throw ValidationException::withMessages([
                    'quantity' => 'The quantity that came back must be between 0 and '.$most.'.',
                ]);
            }
            $this->stock->giveBack($locked, $workOrder, $quantity, $user->id);
            $locked->update([
                'quantity_returned' => $quantity,
                'returned_by' => $user->id,
                'returned_at' => now(),
                'status' => $before === S::ISSUED ? S::CANCELLED : $before,
            ]);

            return $locked;
        });
        $this->log($workOrder, $part, $before, 'status_changed');

        return $part;
    }

    /**
     * The older screens change or delete a used part directly. One that was taken out of the stock
     * can't go that way: the stock would keep the old number.
     */
    public function assertNotFromStock(WorkOrderPart $part): void
    {
        if ($part->spare_part_id !== null && $this->stock->tookFromStock($part)) {
            abort(422, 'This part was taken out of the stock, so its record stays. The stock is corrected with a count.');
        }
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

    /**
     * An Industrial part comes from the machine's parts list: the place picked must be on the
     * work order's machine or one of its units or components.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function fromPartsList(WorkOrder $workOrder, array $data): array
    {
        if (! $workOrder->asset_id) {
            throw ValidationException::withMessages([
                'asset_id' => 'Set the machine on this Industrial work order before adding parts.',
            ]);
        }
        $placeId = $data['asset_spare_part_id'] ?? null;
        if ($placeId === null || $placeId === '') {
            throw ValidationException::withMessages([
                'asset_spare_part_id' => 'Pick the part from the machine\'s parts list.',
            ]);
        }

        $workOrder->loadMissing('asset');
        $place = AssetSparePart::query()->with('sparePart')->find((int) $placeId);
        if (! $place || ! in_array((int) $place->asset_id, $this->catalog->assetIdsUnder($workOrder->asset), true)) {
            throw ValidationException::withMessages([
                'asset_spare_part_id' => 'This part is not on the work order\'s machine.',
            ]);
        }

        return [
            'asset_id' => (int) $place->asset_id,
            'spare_part_id' => (int) $place->spare_part_id,
            'part_number' => $place->sparePart->part_number,
            'description' => $place->sparePart->description,
            // The part's own unit; only a part with none takes the unit the user chose.
            'unit' => $place->unit ?: ($place->sparePart->unit ?: (($data['unit'] ?? null) ?: 'pcs')),
        ];
    }

    private function assertHandsOut(WorkOrderPart $part, User $user): void
    {
        $this->keepers->mark([$part], $user);
        if (! $part->mayHandOut) {
            abort(403, $part->spare_part_id !== null && $user->can(PermissionEnum::WORK_ORDER_PARTS_APPROVE)
                ? 'This site has a store keeper: they hand out its parts and take them back.'
                : 'You do not have permission to hand out this part.');
        }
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
     * @param  (\Closure(WorkOrderPart): void)|null  $first  runs in the same transaction, before the status changes
     */
    private function move(WorkOrderPart $part, array $from, int $to, array $fields, ?\Closure $first = null): WorkOrderPart
    {
        $workOrder = $part->workOrder;
        $this->assertOpen($workOrder);

        $before = null;
        $part = DB::transaction(function () use ($part, $from, $to, $fields, $first, &$before) {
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
            if ($first) {
                $first($locked);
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
                'quantity_returned' => $part->quantity_returned,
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
