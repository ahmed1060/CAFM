<?php

namespace App\Support;

use App\Enums\PermissionEnum;
use App\Enums\WorkOrderStatusEnum as S;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * P1-25 (BE-03, PERF-10): the one table of status changes a work order may make, and the
 * locked transaction every change runs in.
 *
 * Each action lists the statuses it may start from. An action listed under "repeat" for a
 * status is a safe repeat: it changes nothing and returns the work order as it is (a double
 * tap on Hold keeps the first SLA freeze; Resume on a running order does nothing).
 * Nothing leaves CLOSED.
 */
final class WorkOrderTransitions
{
    public const ASSIGN = 'assign';

    public const REASSIGN = 'reassign';

    public const REASSIGN_SAME = 'reassign_same';

    public const RESPOND = 'respond';

    public const START = 'start';

    public const HOLD = 'hold';

    public const RESUME = 'resume';

    public const COMPLETE = 'complete';

    public const COMPLETE_OPEN_PPM = 'complete_open_ppm';

    public const CLOSE = 'close';

    /** @var array<string, list<int>> action => statuses it may start from */
    public const ALLOWED = [
        // Assign (or hand to another technician) at any point until the order is closed.
        self::ASSIGN => [S::SUBMITTED, S::ASSIGNED, S::RESPONDING, S::IN_PROGRESS, S::ON_HOLD, S::REASSIGNED, S::PENDING_REVIEW],
        self::REASSIGN => [S::SUBMITTED, S::ASSIGNED, S::RESPONDING, S::IN_PROGRESS, S::ON_HOLD, S::REASSIGNED, S::PENDING_REVIEW],
        // Supervisor sends finished work back to the same technician.
        self::REASSIGN_SAME => [S::PENDING_REVIEW],
        self::RESPOND => [S::ASSIGNED, S::REASSIGNED, S::ON_HOLD],
        // Start needs a technician; starting from hold also resumes the SLA.
        self::START => [S::ASSIGNED, S::RESPONDING, S::REASSIGNED, S::ON_HOLD],
        self::HOLD => [S::SUBMITTED, S::ASSIGNED, S::RESPONDING, S::IN_PROGRESS, S::REASSIGNED],
        self::RESUME => [S::ON_HOLD],
        // Corrective: finished work goes to review.
        self::COMPLETE => [S::ASSIGNED, S::RESPONDING, S::IN_PROGRESS, S::ON_HOLD, S::REASSIGNED],
        // Open PPM: finishing closes the order (a generated PPM order can be done while still "submitted").
        self::COMPLETE_OPEN_PPM => [S::SUBMITTED, S::ASSIGNED, S::RESPONDING, S::IN_PROGRESS, S::ON_HOLD, S::REASSIGNED],
        // Close only after review.
        self::CLOSE => [S::PENDING_REVIEW],
    ];

    /** @var array<string, list<int>> action => statuses where the action is a safe repeat */
    public const REPEAT = [
        self::RESPOND => [S::RESPONDING],
        self::START => [S::IN_PROGRESS],
        self::HOLD => [S::ON_HOLD],
        self::RESUME => [S::IN_PROGRESS],
    ];

    private const MESSAGES = [
        self::ASSIGN => 'This work order is closed and cannot be assigned.',
        self::REASSIGN => 'This work order is closed and cannot be reassigned.',
        self::REASSIGN_SAME => 'Only work orders in pending review can be re-assigned to the same technician.',
        self::RESPOND => 'This work order cannot be marked as responding in its current state.',
        self::START => 'This work order cannot be started in its current state.',
        self::HOLD => 'This work order cannot be set on hold in its current state.',
        self::RESUME => 'Only work orders currently on hold can be resumed to in progress.',
        self::COMPLETE => 'This work order cannot be completed in its current state.',
        self::COMPLETE_OPEN_PPM => 'This work order cannot be completed in its current state.',
        self::CLOSE => 'Only work orders in pending review can be closed.',
    ];

    public static function allows(string $action, int $status): bool
    {
        return in_array($status, self::ALLOWED[$action] ?? [], true);
    }

    public static function isRepeat(string $action, int $status): bool
    {
        return in_array($status, self::REPEAT[$action] ?? [], true);
    }

    /**
     * @throws ValidationException when the work order's status does not allow the action
     */
    public static function assert(string $action, WorkOrder $workOrder): void
    {
        if (! self::allows($action, (int) $workOrder->status)) {
            throw ValidationException::withMessages([
                'status' => [self::MESSAGES[$action] ?? 'This status change is not allowed.'],
            ]);
        }
    }

    /**
     * CC-24: work on hold, PPM or corrective, goes on only through someone with
     * work_orders.resume. Starting or finishing it is not a way around Resume, and neither is
     * assigning it: the work stays on hold with its new technician.
     */
    public static function assertMayLeaveHold(string $action, WorkOrder $workOrder): void
    {
        $user = Auth::user();

        if ($user === null
            || (int) $workOrder->status !== S::ON_HOLD
            || ! in_array($action, [self::RESPOND, self::START, self::RESUME, self::COMPLETE, self::COMPLETE_OPEN_PPM], true)) {
            return;
        }

        abort_unless(
            $user->can(PermissionEnum::WORK_ORDERS_RESUME),
            403,
            'This work is on hold. A supervisor has to resume it first.'
        );
    }

    /**
     * CC-28: work on hold whose technician is no longer available goes on only once somebody has
     * it, so it never runs with nobody on it.
     */
    private static function assertHasTechnicianToGoOn(string $action, WorkOrder $workOrder): void
    {
        if ((int) $workOrder->status === S::ON_HOLD
            && $workOrder->needsReassign()
            && in_array($action, [self::RESPOND, self::START, self::RESUME, self::COMPLETE, self::COMPLETE_OPEN_PPM], true)) {
            throw ValidationException::withMessages([
                'assigned_to' => ['The technician is no longer available. Assign another technician first.'],
            ]);
        }
    }

    /**
     * Run a status change inside one transaction, on a fresh copy of the row locked for update,
     * so two requests on the same order run one after the other and the second one sees the
     * first one's result. A safe repeat returns the order unchanged; a refused change throws 422
     * and writes nothing.
     *
     * @param  callable(WorkOrder): WorkOrder  $change
     */
    public static function run(WorkOrder $workOrder, string $action, callable $change): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $action, $change) {
            /** @var WorkOrder $locked */
            $locked = WorkOrder::query()->whereKey($workOrder->getKey())->lockForUpdate()->firstOrFail();

            if (self::isRepeat($action, (int) $locked->status)) {
                return $locked;
            }

            self::assert($action, $locked);
            self::assertMayLeaveHold($action, $locked);
            self::assertHasTechnicianToGoOn($action, $locked);

            return $change($locked);
        });
    }
}
