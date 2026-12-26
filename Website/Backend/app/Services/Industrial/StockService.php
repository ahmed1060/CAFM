<?php

namespace App\Services\Industrial;

use App\Enums\StockMovementTypeEnum as Type;
use App\Enums\WorkOrderPartStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Models\SparePart;
use App\Models\SparePartMovement;
use App\Models\SparePartStock;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Warehouse, part 1 (step 5.1, docs/v7/WAREHOUSE-DESIGN.md). Every change of a part's stock at a
 * site is made here: the stock row is locked, the change is written as a movement, and the number
 * on the stock row follows it. So the stock is always the sum of its movements, and two people
 * issuing the last piece wait for each other.
 *
 *   on hand     what is on the shelf; empty = unknown, until the first count
 *   reserved    approved for open work orders of the site and not issued yet. It is read from the
 *               work orders each time, not stored, so closing or deleting one frees its parts
 *   available   on hand less reserved; below zero = approved more than there is
 *
 * A part whose stock is unknown is issued without touching a number, as before, so the warehouse
 * can be used before every part is counted.
 */
class StockService
{
    /** Reasons the system writes itself. The screens translate them; any other reason is a person's words. */
    public const REASON_PARTS_FILE = 'parts_file';

    public const REASON_PARTS_FORM = 'parts_form';

    public const REASON_TEST_DATA = 'test_data';

    // ---- Changes ------------------------------------------------------------------------------

    /**
     * What is on the shelf now. The difference becomes a movement; the same number again adds
     * nothing. An empty count makes the stock unknown again.
     */
    public function count(SparePart $part, int $siteId, ?float $onHand, ?string $reason, ?int $userId): SparePartStock
    {
        return DB::transaction(function () use ($part, $siteId, $onHand, $reason, $userId) {
            $stock = $this->lock((int) $part->id, $siteId);
            $before = $stock->quantity_on_hand;
            $after = $onHand === null ? null : round($onHand, 2);
            if ($before !== $after) {
                $this->write($stock, Type::COUNT, round((float) $after - (float) $before, 2), $after, [
                    'reason' => $reason,
                    'created_by' => $userId,
                ]);
            }

            return $stock;
        });
    }

    /** New parts came in. A part never counted at the site is counted first: its number would mean nothing. */
    public function receive(SparePart $part, int $siteId, float $quantity, ?string $reference, ?string $note, ?int $userId): SparePartStock
    {
        return DB::transaction(function () use ($part, $siteId, $quantity, $reference, $note, $userId) {
            $stock = $this->lock((int) $part->id, $siteId);
            if ($stock->quantity_on_hand === null) {
                throw ValidationException::withMessages([
                    'quantity' => 'The stock of this part is not known yet. Count what is on the shelf first, then receive.',
                ]);
            }
            $this->change($stock, Type::RECEIVE, $quantity, [
                'reference' => $reference,
                'reason' => $note,
                'created_by' => $userId,
            ]);

            return $stock;
        });
    }

    /**
     * Take an approved part out for its work order. Refused when there are not enough, or when
     * what is there is kept for a work order approved before this one.
     */
    public function issue(WorkOrderPart $part, WorkOrder $workOrder, int $userId): void
    {
        $this->takeOut($part, $workOrder, $userId, function (SparePartStock $stock) use ($part) {
            $approved = $this->approvedParts([$stock->spare_part_id], (int) $stock->site_id);
            $earlier = $approved->takeUntil(fn (WorkOrderPart $other) => (int) $other->id === (int) $part->id);
            $holders = $this->covered($earlier, $stock->quantity_on_hand);
            $kept = (float) $holders->sum('quantity');
            if (round($stock->quantity_on_hand - $kept, 2) >= (float) $part->quantity) {
                return;
            }
            $this->refuse(sprintf(
                '%s on hand, and %s kept for work orders approved before this one (%s). Receive more, or reject the earlier request.',
                $this->text($stock->quantity_on_hand),
                $this->text($kept),
                $holders->map(fn (WorkOrderPart $other) => $other->workOrder?->wo_number)->filter()->unique()->take(3)->implode(', '),
            ));
        });
    }

    /**
     * A part fitted without a request (decision Q4 of S3) left the shelf too. It may take only what
     * is not kept for an approved request.
     */
    public function takeWithoutRequest(WorkOrderPart $part, WorkOrder $workOrder, int $userId): void
    {
        $this->takeOut($part, $workOrder, $userId, function (SparePartStock $stock) use ($part) {
            $kept = (float) $this->covered(
                $this->approvedParts([$stock->spare_part_id], (int) $stock->site_id),
                $stock->quantity_on_hand,
            )->sum('quantity');
            if (round($stock->quantity_on_hand - $kept, 2) < (float) $part->quantity) {
                $this->refuse(sprintf(
                    '%s on hand, and %s of them kept for approved requests. Send a request for this part instead.',
                    $this->text($stock->quantity_on_hand),
                    $this->text($kept),
                ));
            }
        });
    }

    /** Parts issued to a work order and back on the shelf. */
    public function giveBack(WorkOrderPart $part, WorkOrder $workOrder, float $quantity, int $userId): void
    {
        if ($quantity <= 0) {
            return;
        }
        DB::transaction(function () use ($part, $workOrder, $quantity, $userId) {
            $stock = $this->lock((int) $part->spare_part_id, (int) $workOrder->site_id);
            if ($stock->quantity_on_hand === null) {
                return; // made unknown since it was issued: the next count has it
            }
            $this->change($stock, Type::RETURN, $quantity, [
                'work_order_part_id' => $part->id,
                'created_by' => $userId,
            ]);
        });
    }

    /** Remove a stock row made by the test data commands, with its history. Nothing else may use this. */
    public function forgetTestStock(SparePartStock $stock): void
    {
        if (! $stock->is_test_data) {
            throw new \LogicException('Only test stock can be removed.');
        }
        DB::transaction(function () use ($stock) {
            DB::table('spare_part_movements')
                ->where(['spare_part_id' => $stock->spare_part_id, 'site_id' => $stock->site_id])->delete();
            $stock->delete();
        });
    }

    // ---- Reading ------------------------------------------------------------------------------

    /** Did this part's stock move at the site by itself: issued, received or returned, not only counted? */
    public function isInUse(int $partId, int $siteId): bool
    {
        return SparePartMovement::query()
            ->where(['spare_part_id' => $partId, 'site_id' => $siteId])
            ->where('type', '!=', Type::COUNT)
            ->exists();
    }

    /** Was this work order part taken out of the stock? */
    public function tookFromStock(WorkOrderPart $part): bool
    {
        return SparePartMovement::query()
            ->where(['work_order_part_id' => $part->id, 'type' => Type::ISSUE])
            ->exists();
    }

    /**
     * Put the reserved quantity on catalog parts whose `stocks` are loaded for this site, for present().
     *
     * @param  iterable<SparePart>  $parts
     */
    public function loadReserved(iterable $parts, int $siteId): void
    {
        $parts = collect($parts)->filter()->unique('id');
        $reserved = $this->approvedParts($parts->pluck('id')->all(), $siteId)
            ->groupBy('spare_part_id')
            ->map(fn (Collection $rows) => round((float) $rows->sum('quantity'), 2));
        foreach ($parts as $part) {
            $part->reservedQuantity = $reserved[$part->id] ?? 0.0;
        }
    }

    /**
     * A part's stock at the site its `stocks` were loaded for, as every screen gets it.
     *
     * @return array<string, mixed>
     */
    public static function present(?SparePart $part): array
    {
        $stock = $part?->relationLoaded('stocks') ? $part->stocks->first() : null;
        $onHand = $stock?->quantity_on_hand;
        $reserved = $part?->reservedQuantity;

        return [
            'quantity_on_hand' => $onHand,
            'reserved' => $reserved,
            'available' => $onHand === null || $reserved === null ? null : round($onHand - $reserved, 2),
            'min_stock' => $stock?->min_stock,
            'location' => $stock?->location,
            'below_min' => $stock?->isBelowMinimum() ?? false,
            'is_test_data' => (bool) ($stock?->is_test_data ?? false),
        ];
    }

    /**
     * The stock next to each part of one work order: is there enough for it? Only for parts still
     * waiting (requested or approved) and whose stock is known.
     *
     * @param  Collection<int, WorkOrderPart>  $parts
     */
    public function loadForWorkOrder(Collection $parts, WorkOrder $workOrder): void
    {
        $waiting = $parts->filter(fn (WorkOrderPart $p) => $p->spare_part_id !== null
            && in_array((int) $p->status, [WorkOrderPartStatusEnum::REQUESTED, WorkOrderPartStatusEnum::APPROVED], true));
        if ($waiting->isEmpty()) {
            return;
        }
        $siteId = (int) $workOrder->site_id;
        $ids = $waiting->pluck('spare_part_id')->unique()->values()->all();
        $stocks = SparePartStock::query()->where('site_id', $siteId)->whereIn('spare_part_id', $ids)->get()->keyBy('spare_part_id');
        $approved = $this->approvedParts($ids, $siteId)->groupBy('spare_part_id');

        foreach ($waiting as $part) {
            $onHand = $stocks->get($part->spare_part_id)?->quantity_on_hand;
            $rows = $approved->get($part->spare_part_id, collect());
            $available = $onHand === null ? null : round($onHand - (float) $rows->sum('quantity'), 2);
            $part->stockInfo = [
                'quantity_on_hand' => $onHand,
                'available' => $available,
                'location' => $stocks->get($part->spare_part_id)?->location,
                'enough' => match (true) {
                    $onHand === null => null,
                    (int) $part->status === WorkOrderPartStatusEnum::APPROVED => $this->covered($rows, $onHand)->contains('id', $part->id),
                    default => $available >= (float) $part->quantity,
                },
            ];
        }
    }

    // ---- Inside -------------------------------------------------------------------------------

    /** The stock row of a part at a site, locked until the transaction ends. Made when there is none. */
    private function lock(int $partId, int $siteId): SparePartStock
    {
        $keys = ['spare_part_id' => $partId, 'site_id' => $siteId];
        SparePartStock::query()->insertOrIgnore($keys + ['created_at' => now(), 'updated_at' => now()]);

        return SparePartStock::query()->where($keys)->lockForUpdate()->firstOrFail();
    }

    private function takeOut(WorkOrderPart $part, WorkOrder $workOrder, int $userId, \Closure $check): void
    {
        if ($part->spare_part_id === null) {
            return; // Facility: free text, no stock
        }
        DB::transaction(function () use ($part, $workOrder, $userId, $check) {
            $known = SparePartStock::query()
                ->where(['spare_part_id' => $part->spare_part_id, 'site_id' => $workOrder->site_id])
                ->lockForUpdate()->first();
            if ($known?->quantity_on_hand === null) {
                return;
            }
            if ($known->quantity_on_hand < (float) $part->quantity) {
                $this->refuse(sprintf(
                    'Not enough in stock: %s on hand, %s needed. Receive more, or count the shelf if the number is wrong.',
                    $this->text($known->quantity_on_hand),
                    $this->text((float) $part->quantity),
                ));
            }
            $check($known);
            $this->change($known, Type::ISSUE, -(float) $part->quantity, [
                'work_order_part_id' => $part->id,
                'created_by' => $userId,
            ]);
        });
    }

    /** @param  array<string, mixed>  $fields */
    private function change(SparePartStock $locked, int $type, float $quantity, array $fields): void
    {
        $quantity = round($quantity, 2);
        $this->write($locked, $type, $quantity, round((float) $locked->quantity_on_hand + $quantity, 2), $fields);
    }

    /** @param  array<string, mixed>  $fields */
    private function write(SparePartStock $locked, int $type, float $quantity, ?float $after, array $fields): void
    {
        SparePartMovement::query()->create($fields + [
            'spare_part_id' => $locked->spare_part_id,
            'site_id' => $locked->site_id,
            'type' => $type,
            'quantity' => $quantity,
            'balance_after' => $after,
        ]);
        $locked->fill(['quantity_on_hand' => $after, 'updated_by' => $fields['created_by'] ?? null])->save();
    }

    /**
     * Parts approved and not issued on the site's open work orders, first approved first.
     *
     * @param  list<int>  $partIds
     * @return Collection<int, WorkOrderPart>
     */
    private function approvedParts(array $partIds, int $siteId): Collection
    {
        if ($partIds === []) {
            return collect();
        }

        return WorkOrderPart::query()
            ->whereIn('spare_part_id', $partIds)
            ->where('status', WorkOrderPartStatusEnum::APPROVED)
            ->whereHas('workOrder', fn ($q) => $q->where('site_id', $siteId)->where('status', '!=', WorkOrderStatusEnum::CLOSED))
            ->with('workOrder:id,wo_number')
            ->orderBy('approved_at')->orderBy('id')
            ->get(['id', 'spare_part_id', 'work_order_id', 'quantity', 'approved_at'])
            ->toBase();
    }

    /**
     * Which approved parts the shelf can serve, first approved first. One that needs more than is
     * left waits for new stock and keeps nothing back: a request for 5 doesn't hold up the 2 that
     * are there.
     *
     * @param  Collection<int, WorkOrderPart>  $approved  of one catalog part
     * @return Collection<int, WorkOrderPart>
     */
    private function covered(Collection $approved, float $onHand): Collection
    {
        $left = $onHand;

        return $approved->filter(function (WorkOrderPart $part) use (&$left) {
            if ((float) $part->quantity > $left) {
                return false;
            }
            $left = round($left - (float) $part->quantity, 2);

            return true;
        })->values();
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['quantity' => $message]);
    }

    private function text(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 2, '.', ''), '0'), '.');
    }
}
