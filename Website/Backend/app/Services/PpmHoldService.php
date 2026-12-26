<?php

namespace App\Services;

use App\Enums\PpmHoldReasonEnum;
use App\Enums\SystemLogAction;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\PpmHold;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatusHistory;
use App\Support\WorkOrderNotifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The rules of a PPM hold (docs/CONCEPT-CHANGES.md, CC-23).
 *
 * - Spare part: the PPM's time stops at once. A supervisor may still reject it.
 * - Any other reason: the time keeps running until a supervisor approves; the approval stops it
 *   from when the hold was asked for, so a late answer does not count against the technician.
 * - Stopped time moves both the SLA targets and the PPM's due date (ppm_due_shift_minutes).
 * - The time stops only up to the expected end. After it, the time runs again, the supervisors
 *   hear, and more time needs a supervisor's approval.
 * - A rejected hold counts as if there had been none: the minutes it added are taken back and
 *   the PPM goes back to the status it had.
 * - Only someone with work_orders.resume takes a PPM out of hold (CC-24, WorkOrderTransitions).
 *
 * Corrective holds do not use this.
 */
class PpmHoldService
{
    public function __construct(private SystemLogService $systemLogService)
    {
    }

    public static function appliesTo(WorkOrder $workOrder): bool
    {
        return (int) $workOrder->work_order_type === WorkOrderTypeEnum::PPM && $workOrder->ppm_plan_id !== null;
    }

    /**
     * Record a new hold on a PPM that is being set on hold (the caller holds the row lock and
     * changes the status). Stops the time at once for a spare part.
     */
    public function start(WorkOrder $workOrder, string $reason, ?string $remarks, ?Carbon $expectedUntil, int $previousStatus, Carbon $now): PpmHold
    {
        if (PpmHold::query()->where('work_order_id', $workOrder->id)->whereNull('ended_at')->exists()) {
            $this->fail('This PPM already has an open hold.');
        }

        $hold = PpmHold::query()->create([
            'work_order_id' => $workOrder->id,
            'reason' => $reason,
            'remarks' => $remarks,
            'expected_until' => $expectedUntil,
            'needs_approval' => ! PpmHoldReasonEnum::freezesAtOnce($reason),
            'previous_status' => $previousStatus,
            'requested_by' => Auth::id(),
        ]);

        if (PpmHoldReasonEnum::freezesAtOnce($reason)) {
            $this->freeze($workOrder, $hold, $now);
        }

        return $hold;
    }

    /**
     * The PPM leaves ON_HOLD (resumed, started, completed, sent back to the queue...). Closes
     * the open hold and keeps the stopped minutes, up to the expected end. Returns false when this
     * is not a PPM with an open hold, so the caller runs the corrective SLA rule instead.
     */
    public function endOnLeavingHold(WorkOrder $workOrder): bool
    {
        if (! self::appliesTo($workOrder)) {
            return false;
        }

        $hold = PpmHold::query()->where('work_order_id', $workOrder->id)->whereNull('ended_at')->latest('id')->first();
        if ($hold === null) {
            return false;
        }

        $this->unfreeze($workOrder, $hold, now());
        $hold->update(['ended_at' => now(), 'ended_by' => Auth::id()]);

        return true;
    }

    /**
     * CC-24: the PPM went to another technician while on hold. The hold goes on as it is; if it is
     * rejected, the work goes back to Assigned, since the new technician has not started it.
     */
    public function technicianChanged(WorkOrder $workOrder): void
    {
        PpmHold::query()
            ->where('work_order_id', $workOrder->id)
            ->whereNull('ended_at')
            ->update(['previous_status' => WorkOrderStatusEnum::ASSIGNED]);
    }

    /**
     * CC-28: the system took the technician off a PPM on hold. The hold goes on as it is; if it is
     * rejected before someone else has the work, the PPM goes back to the queue.
     */
    public function technicianRemoved(WorkOrder $workOrder): void
    {
        PpmHold::query()
            ->where('work_order_id', $workOrder->id)
            ->whereNull('ended_at')
            ->update(['previous_status' => WorkOrderStatusEnum::SUBMITTED]);
    }

    /**
     * A supervisor approves or rejects the open hold. When the time is running (another reason,
     * or a hold whose expected end passed), an approval needs an expected end in the future and
     * covers the whole hold: the time stops from when it was asked for.
     */
    public function decide(WorkOrder $workOrder, bool $approve, ?string $note, ?Carbon $expectedUntil, User $actor): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $approve, $note, $expectedUntil, $actor) {
            [$locked, $hold] = $this->lockOpenHold($workOrder);

            if ($hold->decision !== null) {
                $this->fail('This hold was already decided.');
            }
            if ((int) $hold->requested_by === (int) $actor->id && ! $actor->isSuperAdmin()) {
                $this->fail('Another supervisor has to decide on a hold you asked for.');
            }

            $now = now();
            $this->settlePassedEnd($locked, $hold, $now);

            if ($approve) {
                $until = $expectedUntil ?? $hold->expected_until;
                if (! $hold->isFrozen() && ($until === null || ! $until->gt($now))) {
                    $this->fail('Give an expected end in the future to approve this hold.');
                }

                $hold->update([
                    'decision' => PpmHold::APPROVED,
                    'decided_by' => $actor->id,
                    'decided_at' => $now,
                    'decision_note' => $note,
                    'expected_until' => $until,
                ] + ($expectedUntil === null ? [] : [
                    // The supervisor's new end answers any request for more time.
                    'extension_until' => null,
                    'extension_requested_by' => null,
                    'extension_requested_at' => null,
                ]));

                if (! $hold->isFrozen()) {
                    // A spare part already kept the minutes up to its expected end: go on from there.
                    $from = $hold->lapsed_at ?? $hold->created_at;
                    $hold->update(['lapsed_at' => null]);
                    $this->freeze($locked, $hold, $from->copy());
                }

                $this->log(SystemLogAction::WORK_ORDER_PPM_HOLD_APPROVED, $locked->fresh(), $hold, $note);
                WorkOrderNotifier::ppmHoldDecided($locked->fresh(), true, $note, $actor->id);

                return $locked->fresh();
            }

            // Rejected: as if there had been no hold.
            $this->dropFreeze($locked, $hold);
            $this->takeBack($locked, $hold);

            $hold->update([
                'decision' => PpmHold::REJECTED,
                'decided_by' => $actor->id,
                'decided_at' => $now,
                'decision_note' => $note,
                'ended_at' => $now,
                'ended_by' => $actor->id,
            ]);

            $locked = $locked->fresh();
            if ((int) $locked->status === WorkOrderStatusEnum::ON_HOLD) {
                $back = $hold->previous_status !== WorkOrderStatusEnum::ON_HOLD ? $hold->previous_status : WorkOrderStatusEnum::IN_PROGRESS;
                $locked->update(['status' => $back]);
                WorkOrderStatusHistory::create([
                    'work_order_id' => $locked->id,
                    'status' => $back,
                    'changed_by' => $actor->id,
                    'comments' => $note,
                    'created_at' => $now,
                ]);
            }

            $this->log(SystemLogAction::WORK_ORDER_PPM_HOLD_REJECTED, $locked->fresh(), $hold, $note);
            WorkOrderNotifier::ppmHoldDecided($locked->fresh(), false, $note, $actor->id);

            return $locked->fresh();
        });
    }

    /** The technician asks for a later expected end. A supervisor has to approve it. */
    public function requestExtension(WorkOrder $workOrder, Carbon $until, ?string $note, User $actor): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $until, $note, $actor) {
            [$locked, $hold] = $this->lockOpenHold($workOrder);

            if ($hold->expected_until !== null && ! $until->gt($hold->expected_until)) {
                $this->fail('Pick a time after the current expected end.');
            }

            $hold->update([
                'extension_until' => $until,
                'extension_requested_by' => $actor->id,
                'extension_requested_at' => now(),
            ]);

            $this->log(SystemLogAction::WORK_ORDER_PPM_HOLD_EXTENSION_REQUESTED, $locked, $hold, $note, [
                'extension_until' => $until->toIso8601String(),
            ]);
            WorkOrderNotifier::ppmHoldExtensionRequested($locked, $until, $note, $actor->id);

            return $locked->fresh();
        });
    }

    /**
     * A supervisor approves or rejects more hold time. When the expected end had already passed,
     * the time stops again from when the technician asked (not back to when it passed).
     */
    public function decideExtension(WorkOrder $workOrder, bool $approve, ?string $note, User $actor): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $approve, $note, $actor) {
            [$locked, $hold] = $this->lockOpenHold($workOrder);

            if ($hold->extension_until === null) {
                $this->fail('There is no request for more time on this hold.');
            }
            if ((int) $hold->extension_requested_by === (int) $actor->id && ! $actor->isSuperAdmin()) {
                $this->fail('Another supervisor has to decide on more time you asked for.');
            }

            $until = $hold->extension_until->copy();
            $askedAt = $hold->extension_requested_at?->copy() ?? now();
            $now = now();
            $this->settlePassedEnd($locked, $hold, $now);

            if (! $approve) {
                $hold->update(['extension_until' => null, 'extension_requested_by' => null, 'extension_requested_at' => null]);
                $this->log(SystemLogAction::WORK_ORDER_PPM_HOLD_EXTENSION_REJECTED, $locked, $hold, $note);
                WorkOrderNotifier::ppmHoldExtensionDecided($locked, false, $note, $actor->id);

                return $locked->fresh();
            }

            if (! $until->gt($now)) {
                $this->fail('The time asked for has already passed. Ask for a new time.');
            }

            $hold->update([
                'expected_until' => $until,
                'extension_until' => null,
                'extension_requested_by' => null,
                'extension_requested_at' => null,
            ]);

            // An approved hold (or a spare part) whose time had passed stops the time again.
            $mayFreeze = ! $hold->needs_approval || $hold->decision === PpmHold::APPROVED;
            if ($mayFreeze && ! $hold->isFrozen() && $hold->lapsed_at !== null && (int) $locked->status === WorkOrderStatusEnum::ON_HOLD) {
                $from = $hold->lapsed_at->copy()->max($askedAt);
                $hold->update(['lapsed_at' => null]);
                $this->freeze($locked, $hold, $from);
            }

            $this->log(SystemLogAction::WORK_ORDER_PPM_HOLD_EXTENSION_APPROVED, $locked->fresh(), $hold, $note, [
                'expected_until' => $until->toIso8601String(),
            ]);
            WorkOrderNotifier::ppmHoldExtensionDecided($locked->fresh(), true, $note, $actor->id);

            return $locked->fresh();
        });
    }

    /**
     * Scheduled: holds whose expected end passed while they stopped the time. The time runs again
     * from the expected end, and the supervisors and the technician hear.
     */
    public function lapseDue(): int
    {
        $count = 0;
        $ids = PpmHold::query()
            ->whereNull('ended_at')
            ->whereNotNull('frozen_since')
            ->whereNotNull('expected_until')
            ->where('expected_until', '<=', now())
            ->pluck('work_order_id');

        foreach ($ids as $workOrderId) {
            $done = DB::transaction(function () use ($workOrderId) {
                $locked = WorkOrder::query()->whereKey($workOrderId)->lockForUpdate()->first();
                $hold = $locked
                    ? PpmHold::query()->where('work_order_id', $locked->id)->whereNull('ended_at')->latest('id')->lockForUpdate()->first()
                    : null;
                if ($hold === null || ! $hold->isFrozen() || $hold->expected_until === null || $hold->expected_until->gt(now()) || $locked->frozen_by_site_archive) {
                    return false;
                }

                $this->unfreeze($locked, $hold, $hold->expected_until->copy());
                $hold->update(['lapsed_at' => $hold->expected_until]);

                $this->log(SystemLogAction::WORK_ORDER_PPM_HOLD_LAPSED, $locked->fresh(), $hold, null, [], User::systemAccountId(), User::class);
                WorkOrderNotifier::ppmHoldLapsed($locked->fresh());

                return true;
            });
            $count += $done ? 1 : 0;
        }

        return $count;
    }

    /**
     * @return array{0: WorkOrder, 1: PpmHold}
     */
    private function lockOpenHold(WorkOrder $workOrder): array
    {
        $locked = WorkOrder::query()->whereKey($workOrder->getKey())->lockForUpdate()->firstOrFail();
        $hold = PpmHold::query()->where('work_order_id', $locked->id)->whereNull('ended_at')->latest('id')->lockForUpdate()->first();

        if ($hold === null || (int) $locked->status !== WorkOrderStatusEnum::ON_HOLD) {
            $this->fail('This PPM has no open hold.');
        }
        if ($locked->frozen_by_site_archive) {
            // The archived site already stops this PPM's time (SiteArchiveService).
            $this->fail('This PPM\'s site is archived. Restore the site first.');
        }

        return [$locked, $hold];
    }

    /**
     * An expected end that passed since the last run of ppm-holds:lapse: let the time run again
     * from that end before a decision, so the minutes in between are not counted as stopped.
     */
    private function settlePassedEnd(WorkOrder $workOrder, PpmHold $hold, Carbon $now): void
    {
        if ($hold->isFrozen() && $hold->expected_until !== null && ! $hold->expected_until->gt($now)) {
            $this->unfreeze($workOrder, $hold, $hold->expected_until->copy());
            $hold->update(['lapsed_at' => $hold->expected_until]);
        }
    }

    /** Stop the SLA and the PPM's due date from $at. */
    private function freeze(WorkOrder $workOrder, PpmHold $hold, Carbon $at): void
    {
        $hold->update(['frozen_since' => $at]);
        $workOrder->update([
            'on_hold_started_at' => $at,
            'ppm_due_frozen_since' => $at,
        ]);

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_SLA_FROZEN,
            $workOrder->fresh(),
            null,
            null,
            [
                'freeze_started_at' => $at->toIso8601String(),
                'reason' => $hold->reason,
                'expected_until' => $hold->expected_until?->toIso8601String(),
            ],
        );
    }

    /** Let the time run again from $at (at most the expected end) and keep the stopped minutes. */
    private function unfreeze(WorkOrder $workOrder, PpmHold $hold, Carbon $at): void
    {
        if (! $hold->isFrozen()) {
            return;
        }

        $start = $hold->frozen_since->copy();
        $end = $hold->expected_until !== null && $at->gt($hold->expected_until) ? $hold->expected_until->copy() : $at->copy();
        $minutes = $end->gt($start) ? (int) $start->diffInMinutes($end, true) : 0;

        $this->shift($workOrder, $minutes, [
            'on_hold_started_at' => null,
            'ppm_due_frozen_since' => null,
        ]);
        $hold->update([
            'frozen_since' => null,
            'applied_minutes' => (int) $hold->applied_minutes + $minutes,
        ]);

        $fresh = $workOrder->fresh();
        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_SLA_RESUMED,
            $fresh,
            null,
            null,
            [
                'freeze_started_at' => $start->toIso8601String(),
                'freeze_ended_at' => $end->toIso8601String(),
                'frozen_minutes' => $minutes,
                'total_frozen_minutes' => (int) $fresh->sla_frozen_minutes,
                'ppm_due_shift_minutes' => (int) $fresh->ppm_due_shift_minutes,
            ],
        );
    }

    /** Stop a freeze without keeping its minutes (a rejected hold). */
    private function dropFreeze(WorkOrder $workOrder, PpmHold $hold): void
    {
        if (! $hold->isFrozen()) {
            return;
        }

        $workOrder->update(['on_hold_started_at' => null, 'ppm_due_frozen_since' => null]);
        $hold->update(['frozen_since' => null]);
    }

    /** Take back the minutes a rejected hold had added. */
    private function takeBack(WorkOrder $workOrder, PpmHold $hold): void
    {
        $minutes = (int) $hold->applied_minutes;
        if ($minutes <= 0) {
            return;
        }

        $this->shift($workOrder->fresh(), -$minutes, []);
        $hold->update(['applied_minutes' => 0]);
    }

    /**
     * Move the SLA targets and the PPM's due date by $minutes (negative to take back).
     *
     * @param  array<string, mixed>  $extra
     */
    private function shift(WorkOrder $workOrder, int $minutes, array $extra): void
    {
        $updates = $extra + [
            'sla_frozen_minutes' => max(0, (int) ($workOrder->sla_frozen_minutes ?? 0) + $minutes),
            'ppm_due_shift_minutes' => max(0, (int) ($workOrder->ppm_due_shift_minutes ?? 0) + $minutes),
        ];

        if ($workOrder->target_response_at) {
            $updates['target_response_at'] = $workOrder->target_response_at->copy()->addMinutes($minutes);
        }
        if ($workOrder->target_resolution_at) {
            $updates['target_resolution_at'] = $workOrder->target_resolution_at->copy()->addMinutes($minutes);
        }

        $workOrder->update($updates);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function log(string $action, WorkOrder $workOrder, PpmHold $hold, ?string $note, array $extra = [], ?int $actorId = null, ?string $actorType = null): void
    {
        $this->systemLogService->recordForSubject(
            $action,
            $workOrder,
            null,
            null,
            array_filter([
                'hold_id' => $hold->id,
                'reason' => $hold->reason,
                'expected_until' => $hold->expected_until?->toIso8601String(),
                'note' => $note,
            ] + $extra, fn ($v) => $v !== null && $v !== ''),
            $actorId,
            $actorType,
        );
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['hold' => [$message]]);
    }
}
