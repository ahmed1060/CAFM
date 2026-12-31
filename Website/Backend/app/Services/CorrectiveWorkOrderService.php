<?php

namespace App\Services;

use App\Enums\SystemLogAction;
use App\Enums\WorkOrderPartStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Events\CorrectiveWorkOrderCreated;
use App\Events\NotificationEvent;
use App\Models\DepartmentCategory;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderMedia;
use App\Models\WorkOrderPart;
use App\Models\WorkOrderStatusHistory;
use App\Repositories\WorkOrderRepository;
use App\Support\MaintenanceDepartment;
use App\Support\SlaLookup;
use App\Support\WorkOrderNotifier;
use App\Support\WorkOrderTransitions;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectiveWorkOrderService extends BaseService
{
    public function __construct(
        private WorkOrderRepository $workOrderRepository,
        private WorkOrderPhotoAttachmentService $workOrderPhotoAttachment,
        private SystemLogService $systemLogService
    ) {
        parent::__construct($workOrderRepository);
    }

    /**
     * Create a new corrective work order with wo_number and SLA targets.
     * Handles photos array by creating WorkOrderMedia records.
     *
     * @param  array $data
     * @return \App\Models\WorkOrder
     */
    public function create($data)
    {
        // Extract photos before creating work order
        $photos = $data['photos'] ?? [];
        unset($data['photos']);
        $data['status'] = WorkOrderStatusEnum::SUBMITTED;

        // P1-31 (D1): service_type and maintenance_category are history only; the request maps
        // them to department_id / department_category_id.
        unset($data['service_type'], $data['maintenance_category']);

        // P1-29 (WO-02, D5): a corrective always has a department; none given means Maintenance.
        // P1-30 (D2): the Maintenance department of the site's company.
        if (empty($data['department_id'])) {
            $companyId = Site::withoutGlobalScopes()->whereKey($data['site_id'] ?? null)->value('company_id');
            $data['department_id'] = MaintenanceDepartment::id((int) $companyId);
        }

        $attempts = 5;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $data['wo_number'] = WorkOrder::generateNextWoNumber($attempt > 1);

            try {
                /** @var WorkOrder $workOrder */
                $workOrder = DB::transaction(function () use ($data, $photos) {
                    $workOrder = parent::create($data);
                    /** @var WorkOrder $workOrder */

                    // SLA targets (target_response_at / target_resolution_at) use "now" at creation — aligns with `created_at` for the new row.
                    $this->setSlaTargets($workOrder);

                    $workOrder = $workOrder->fresh();

                    WorkOrderStatusHistory::create([
                        'work_order_id' => $workOrder->id,
                        'status' => WorkOrderStatusEnum::SUBMITTED,
                        'changed_by' => $workOrder->created_by,
                        'comments' => 'Work order created',
                        'created_at' => $workOrder->created_at,
                    ]);

                    if (! empty($photos) && is_array($photos)) {
                        $this->attachPhotos($workOrder, $photos);
                    }

                    return $workOrder;
                });

                event(new CorrectiveWorkOrderCreated($workOrder, null));

                $workOrder = $workOrder->fresh();
                $this->systemLogService->recordForSubject(
                    SystemLogAction::WORK_ORDER_CREATED,
                    $workOrder,
                    null,
                    $workOrder->systemLogSnapshot(),
                    ['stream' => 'corrective']
                );

                return $workOrder;
            } catch (QueryException $exception) {
                $isLastAttempt = $attempt === $attempts;
                if ($isLastAttempt || ! WorkOrder::isDuplicateWoNumberQueryException($exception)) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Failed to create corrective work order with a unique wo_number.');
    }

    public function attachPhotos(WorkOrder $workOrder, array $photos): void
    {
        $this->workOrderPhotoAttachment->attachFromTmpPaths($workOrder, $photos);
        if ($photos !== []) {
            $this->systemLogService->recordForSubject(
                SystemLogAction::WORK_ORDER_PHOTOS_ATTACHED,
                $workOrder->fresh(),
                null,
                null,
                ['photo_count' => count($photos)]
            );
        }
    }
    /**
     * Assign corrective work order to a technician.
     *
     * @param  \App\Models\WorkOrder $workOrder
     * @param  int $assignedToUserId
     * @param  int $assignedByUserId
     * @return \App\Models\WorkOrder
     */
    public function assign(WorkOrder $workOrder, int $assignedToUserId, int $assignedByUserId): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::ASSIGN, fn (WorkOrder $locked) => $this->applyAssign($locked, $assignedToUserId, $assignedByUserId));
    }

    private function applyAssign(WorkOrder $workOrder, int $assignedToUserId, int $assignedByUserId): WorkOrder
    {
        $prevAssignedTo = $workOrder->assigned_to;
        $prevStatus = $workOrder->status;

        // CC-24: work on hold stays on hold with its new technician, and its time stays stopped,
        // until someone with work_orders.resume resumes it.
        $onHold = (int) $prevStatus === WorkOrderStatusEnum::ON_HOLD;
        $status = $onHold ? WorkOrderStatusEnum::ON_HOLD : WorkOrderStatusEnum::ASSIGNED;

        $updates = [
            'assigned_to' => $assignedToUserId,
            'status' => $status,
        ];

        // Treat assignment as "responded" for SLA tracking (first technician acknowledgement point).
        if (! $workOrder->responded_at) {
            $updates['responded_at'] = now();
        }

        // CC-25: finished work sent to another technician is open again, as with the same one.
        if ((int) $prevStatus === WorkOrderStatusEnum::PENDING_REVIEW) {
            $updates['completed_at'] = null;
            $updates['closed_at'] = null;
        }

        $this->workOrderRepository->update($workOrder, $updates);

        // Create or update assignment record (single record per work order)
        WorkOrderAssignment::put((int) $workOrder->id, [
            'assigned_to' => $assignedToUserId,
            'assigned_by' => $assignedByUserId,
            'remarks' => null,
        ]);

        // A PPM can come through the corrective endpoints too; a corrective has no such hold.
        if ($onHold && (int) $prevAssignedTo !== $assignedToUserId) {
            app(PpmHoldService::class)->technicianChanged($workOrder);
        }

        // Create status history entry
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => $status,
            'changed_by' => $assignedByUserId,
            'comments' => $onHold ? 'Assigned to a technician while on hold' : null,
            'created_at' => now(),
        ]);

        $receiver = User::find($assignedToUserId);
        $sender = User::find($assignedByUserId);
        if ($receiver && $sender) {
            event(new NotificationEvent(
                receiver: $receiver,
                sender: $sender,
                title: ['en' => 'Corrective work order assigned', 'ar' => 'تم إسناد أمر عمل تصحيحي إليك'],
                content: WorkOrderNotifier::assignedText($workOrder, $onHold),
                reference: $workOrder
            ));
        }

        $fresh = $workOrder->fresh();
        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_ASSIGNED,
            $fresh,
            [
                'assigned_to' => $prevAssignedTo !== null ? (int) $prevAssignedTo : null,
                'status' => (int) $prevStatus,
            ],
            [
                'assigned_to' => $fresh->assigned_to !== null ? (int) $fresh->assigned_to : null,
                'status' => (int) $fresh->status,
            ],
            ['assigned_by' => $assignedByUserId]
        );

        // P1-35 (FRM-17): the technician taken off hears about it too.
        WorkOrderNotifier::technicianRemoved($fresh, $prevAssignedTo !== null ? (int) $prevAssignedTo : null, $assignedByUserId);

        return $fresh;
    }

    /**
     * Reassign corrective work order to another technician.
     * Only updates the assigned technician, keeps current status, tracks in history.
     */
    public function reassign(WorkOrder $workOrder, int $assignedToUserId, int $assignedByUserId): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::REASSIGN, fn (WorkOrder $locked) => $this->applyReassign($locked, $assignedToUserId, $assignedByUserId));
    }

    private function applyReassign(WorkOrder $workOrder, int $assignedToUserId, int $assignedByUserId): WorkOrder
    {
        $prevAssignedTo = $workOrder->assigned_to;

        // Only update assigned_to, keep current status
        $this->workOrderRepository->update($workOrder, [
            'assigned_to' => $assignedToUserId,
        ]);

        // Update existing assignment (not create new)
        $assignment = $workOrder->assignment;
        if (! $assignment) {
            // Create if doesn't exist
            $assignment = WorkOrderAssignment::put($workOrder->id, [
                'assigned_to' => $assignedToUserId,
                'assigned_by' => $assignedByUserId,
            ]);
        } else {
            $assignment->update([
                'assigned_to' => $assignedToUserId,
                'assigned_by' => $assignedByUserId,
            ]);
        }

        // Create status history entry with current status (reassignment tracked)
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => $workOrder->status, // Keep current status
            'changed_by' => $assignedByUserId,
            'comments' => 'Reassigned to different technician',
            'created_at' => now(),
        ]);

        $fresh = $workOrder->fresh();
        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_REASSIGNED,
            $fresh,
            ['assigned_to' => $prevAssignedTo !== null ? (int) $prevAssignedTo : null],
            ['assigned_to' => $fresh->assigned_to !== null ? (int) $fresh->assigned_to : null],
            ['reassigned_by' => $assignedByUserId]
        );

        // P1-35 (FRM-17): both the new and the old technician hear about the change.
        $newTechnician = User::find($assignedToUserId);
        $sender = User::find($assignedByUserId);
        if ($newTechnician && $sender && (int) $prevAssignedTo !== $assignedToUserId) {
            event(new NotificationEvent(
                receiver: $newTechnician,
                sender: $sender,
                title: ['en' => 'Corrective work order assigned', 'ar' => 'تم إسناد أمر عمل تصحيحي إليك'],
                content: WorkOrderNotifier::assignedText($fresh),
                reference: $fresh
            ));
        }
        WorkOrderNotifier::technicianRemoved($fresh, $prevAssignedTo !== null ? (int) $prevAssignedTo : null, $assignedByUserId);

        return $fresh;
    }

    /**
     * Re-assign to the SAME technician (supervisor action).
     *
     * Use-case: supervisor rejects completion (PENDING_REVIEW) and sends the same technician back.
     * - Keeps assigned_to unchanged (must already be set).
     * - Sets status to REASSIGNED.
     * - Clears completed_at/closed_at so SLA resolution continues until final close.
     * - Stores remarks in status history (and assignment.remarks for reference).
     */
    public function reassignSameTechnician(WorkOrder $workOrder, string $remarks, int $assignedByUserId): WorkOrder
    {
        if ((int) $workOrder->work_order_type !== \App\Enums\WorkOrderTypeEnum::CORRECTIVE) {
            $this->throwValidationException('This action is only for corrective work orders.');
        }

        if ($workOrder->assigned_to === null) {
            $this->throwValidationException('Work order must be assigned before it can be re-assigned.');
        }

        // P1-25: the status check runs on the locked row inside the transaction.
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::REASSIGN_SAME, function (WorkOrder $workOrder) use ($remarks, $assignedByUserId) {
            $prevStatus = $workOrder->status;

            $this->workOrderRepository->update($workOrder, [
                'status' => WorkOrderStatusEnum::REASSIGNED,
                'completed_at' => null,
                'closed_at' => null,
            ]);

            $fresh = $workOrder->fresh();

            $assignment = $fresh->assignment;
            if ($assignment) {
                $assignment->update([
                    'assigned_to' => $fresh->assigned_to,
                    'assigned_by' => $assignedByUserId,
                    'remarks' => $remarks,
                ]);
            } else {
                WorkOrderAssignment::put($fresh->id, [
                    'assigned_to' => $fresh->assigned_to,
                    'assigned_by' => $assignedByUserId,
                    'remarks' => $remarks,
                ]);
            }

            WorkOrderStatusHistory::create([
                'work_order_id' => $fresh->id,
                'status' => WorkOrderStatusEnum::REASSIGNED,
                'changed_by' => $assignedByUserId,
                'comments' => $remarks,
                'created_at' => now(),
            ]);

            $this->systemLogService->recordForSubject(
                SystemLogAction::WORK_ORDER_REASSIGNED_SAME,
                $fresh,
                ['status' => (int) $prevStatus],
                ['status' => (int) $fresh->status],
                ['remarks' => $remarks, 'supervisor_id' => $assignedByUserId],
                $assignedByUserId,
                User::class
            );

            WorkOrderNotifier::sentBack($fresh, $remarks, $assignedByUserId);

            return $fresh;
        });
    }

    /**
     * Set status to responding (technician acknowledged).
     */
    public function setResponding(WorkOrder $workOrder): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::RESPOND, fn (WorkOrder $locked) => $this->applySetResponding($locked));
    }

    private function applySetResponding(WorkOrder $workOrder): WorkOrder
    {
        $prevStatus = $workOrder->status;

        // Resume SLA if was on hold before status change
        $wasOnHold = $workOrder->status === WorkOrderStatusEnum::ON_HOLD;

        $updates = ['status' => WorkOrderStatusEnum::RESPONDING];
        if (! $workOrder->responded_at) {
            $updates['responded_at'] = now();
        }
        $this->workOrderRepository->update($workOrder, $updates);

        $workOrder = $workOrder->fresh();

        // Resume SLA if was on hold
        if ($wasOnHold) {
            $this->resumeSlaIfOnHold($workOrder);
            $workOrder = $workOrder->fresh();
        }

        // Create status history entry
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::RESPONDING,
            'changed_by' => Auth::id(),
            'comments' => null,
            'created_at' => now(),
        ]);

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_RESPONDING,
            $workOrder,
            ['status' => (int) $prevStatus],
            ['status' => (int) $workOrder->status]
        );

        return $workOrder;
    }

    /**
     * Start work (status in_progress).
     */
    public function start(WorkOrder $workOrder): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::START, fn (WorkOrder $locked) => $this->applyStart($locked));
    }

    private function applyStart(WorkOrder $workOrder): WorkOrder
    {
        $prevStatus = $workOrder->status;

        // Resume SLA if was on hold before status change
        $wasOnHold = $workOrder->status === WorkOrderStatusEnum::ON_HOLD;

        $updates = [
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'started_at' => now(),
        ];
        if (! $workOrder->responded_at) {
            $updates['responded_at'] = now();
        }
        $this->workOrderRepository->update($workOrder, $updates);

        $workOrder = $workOrder->fresh();

        // Resume SLA if was on hold
        if ($wasOnHold) {
            $this->resumeSlaIfOnHold($workOrder);
            $workOrder = $workOrder->fresh();
        }

        // Create status history entry
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'changed_by' => Auth::id(),
            'comments' => null,
            'created_at' => now(),
        ]);

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_STARTED,
            $workOrder,
            ['status' => (int) $prevStatus],
            ['status' => (int) $workOrder->status]
        );

        return $workOrder;
    }

    /**
     * When the assigned technician scans the asset QR: move corrective WO to in progress and record response/start times for SLA.
     * Idempotent if already in progress with timestamps set.
     */
    public function beginWorkFromAssetQrScan(WorkOrder $workOrder, int $actingUserId): WorkOrder
    {
        // P1-25: decide on the locked row, so two scans at once make one change.
        return DB::transaction(function () use ($workOrder, $actingUserId) {
            /** @var WorkOrder $locked */
            $locked = WorkOrder::query()->whereKey($workOrder->getKey())->lockForUpdate()->firstOrFail();

            return $this->applyBeginWorkFromAssetQrScan($locked, $actingUserId);
        });
    }

    private function applyBeginWorkFromAssetQrScan(WorkOrder $workOrder, int $actingUserId): WorkOrder
    {

        if ((int) $workOrder->assigned_to !== $actingUserId) {
            $this->throwValidationException('You are not assigned to this work order.');
        }

        if ($workOrder->status === WorkOrderStatusEnum::ON_HOLD) {
            $this->throwValidationException('Work order is on hold. Clear on hold before scanning the asset.');
        }

        if (in_array($workOrder->status, [
            WorkOrderStatusEnum::PENDING_REVIEW,
            WorkOrderStatusEnum::CLOSED,
        ], true)) {
            $this->throwValidationException('This work order is no longer active.');
        }

        if ($workOrder->status === WorkOrderStatusEnum::SUBMITTED) {
            $this->throwValidationException('Work order must be assigned before scanning the asset.');
        }

        if (
            $workOrder->status === WorkOrderStatusEnum::IN_PROGRESS
            && $workOrder->started_at !== null
            && $workOrder->responded_at !== null
        ) {
            return $workOrder->fresh();
        }

        $updates = [
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
        ];

        if ($workOrder->responded_at === null) {
            $updates['responded_at'] = now();
        }

        if ($workOrder->started_at === null) {
            $updates['started_at'] = now();
        }

        if ($workOrder->status === WorkOrderStatusEnum::IN_PROGRESS) {
            unset($updates['status']);
        }

        if ($updates !== []) {
            $prevStatus = $workOrder->status;

            $this->workOrderRepository->update($workOrder, $updates);
            $workOrder = $workOrder->fresh();

            WorkOrderStatusHistory::create([
                'work_order_id' => $workOrder->id,
                'status' => WorkOrderStatusEnum::IN_PROGRESS,
                'changed_by' => $actingUserId,
                'comments' => 'Arrived at asset (QR scan)',
                'created_at' => now(),
            ]);

            $this->systemLogService->recordForSubject(
                SystemLogAction::WORK_ORDER_QR_PROGRESS,
                $workOrder,
                ['status' => (int) $prevStatus],
                ['status' => (int) $workOrder->status],
                ['via' => 'asset_qr_scan'],
                $actingUserId,
                User::class
            );
        }

        return $workOrder->fresh();
    }

    /**
     * Complete work (status pending_review).
     * When the work order is PPM-linked, updates the linked ppm_plan.last_completed.
     */
    public function complete(WorkOrder $workOrder, ?string $notes = null): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::COMPLETE, fn (WorkOrder $locked) => $this->applyComplete($locked, $notes));
    }

    private function applyComplete(WorkOrder $workOrder, ?string $notes = null): WorkOrder
    {
        $this->assertCorrectiveCompletionRequirements($workOrder);

        $prevStatus = $workOrder->status;

        // Resume SLA if was on hold before status change
        $wasOnHold = $workOrder->status === WorkOrderStatusEnum::ON_HOLD;

        $this->workOrderRepository->update($workOrder, [
            'status' => WorkOrderStatusEnum::PENDING_REVIEW,
            'completed_at' => now(),
        ]);

        $workOrder = $workOrder->fresh();

        // Resume SLA if was on hold
        if ($wasOnHold) {
            $this->resumeSlaIfOnHold($workOrder);
            $workOrder = $workOrder->fresh();
        }

        $completionComments = $notes !== null && $notes !== '' ? $notes : null;

        // Create status history entry
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::PENDING_REVIEW,
            'changed_by' => Auth::id(),
            'comments' => $completionComments,
            'created_at' => now(),
        ]);

        if ($workOrder->ppm_plan_id && $workOrder->completed_at) {
            PpmPlan::where('id', $workOrder->ppm_plan_id)->update([
                'last_completed' => $workOrder->completed_at->toDateString(),
            ]);
        }

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_PENDING_REVIEW,
            $workOrder,
            ['status' => (int) $prevStatus],
            ['status' => (int) $workOrder->status],
            $notes !== null && $notes !== '' ? ['notes' => $notes] : null
        );

        WorkOrderNotifier::pendingReview($workOrder);

        return $workOrder;
    }

    /** Enforces checklist completion (pivot) and presence of work-order photos before pending_review. */
    private function assertCorrectiveCompletionRequirements(WorkOrder $workOrder): void
    {
        $tasks = $workOrder->maintenanceTasks()->get();

        if ($tasks->isNotEmpty()) {
            foreach ($tasks as $task) {
                if (! $task->pivot->completed) {
                    $this->throwValidationException('All checklist tasks must be completed before completing the work order.');
                }
            }
        }

        $mediaQuery = WorkOrderMedia::query()->where('work_order_id', $workOrder->id);
        if ($workOrder->started_at) {
            $mediaQuery->where('created_at', '>=', $workOrder->started_at);
        }

        if ($mediaQuery->count() < 1) {
            $message = $workOrder->started_at
                ? 'Upload at least one photo after the work order was started before completing.'
                : 'Upload at least one photo before completing the work order.';

            $this->throwValidationException($message);
        }
    }

    /**
     * Set corrective work order on hold with mandatory reason and comments.
     * Freezes SLA timer by recording on_hold_started_at.
     */
    public function setOnHold(WorkOrder $workOrder, string $reason, string $onHoldComments): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::HOLD, fn (WorkOrder $locked) => $this->applySetOnHold($locked, $reason, $onHoldComments));
    }

    private function applySetOnHold(WorkOrder $workOrder, string $reason, string $onHoldComments): WorkOrder
    {
        $prevStatus = $workOrder->status;
        $now = now();

        $this->workOrderRepository->update($workOrder, [
            'status' => WorkOrderStatusEnum::ON_HOLD,
            'on_hold_reason' => $reason,
            'on_hold_started_at' => $now,
        ]);

        // Update assignment with on_hold_comments
        $assignment = $workOrder->assignment;
        if ($assignment) {
            $assignment->update(['on_hold_comments' => $onHoldComments]);
        } else {
            // Create assignment if doesn't exist
            $assignment = WorkOrderAssignment::put($workOrder->id, [
                'assigned_to' => $workOrder->assigned_to ?? Auth::id(),
                'assigned_by' => Auth::id(),
                'on_hold_comments' => $onHoldComments,
            ]);
        }

        // Create status history entry
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::ON_HOLD,
            'changed_by' => Auth::id(),
            'comments' => $onHoldComments,
            'created_at' => $now,
        ]);

        $fresh = $workOrder->fresh();
        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_ON_HOLD,
            $fresh,
            ['status' => (int) $prevStatus],
            ['status' => (int) $fresh->status],
            [
                'reason' => $reason,
                'remarks' => $onHoldComments,
            ]
        );

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_SLA_FROZEN,
            $fresh,
            null,
            null,
            [
                'freeze_started_at' => $now->toIso8601String(),
                'reason' => $reason,
            ]
        );

        WorkOrderNotifier::onHold($fresh, $reason);
        WorkOrderNotifier::onHoldNeedsResume($fresh, $reason);

        return $fresh;
    }

    /**
     * Resume a corrective work order from ON_HOLD back to IN_PROGRESS.
     * Resumes the SLA timer and records status history + system log.
     */
    public function setOnProgress(WorkOrder $workOrder): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::RESUME, fn (WorkOrder $locked) => $this->applySetOnProgress($locked));
    }

    private function applySetOnProgress(WorkOrder $workOrder): WorkOrder
    {
        if ($workOrder->status !== WorkOrderStatusEnum::ON_HOLD) {
            $this->throwValidationException('Only work orders currently on hold can be resumed to in progress.');
        }

        $prevStatus = $workOrder->status;
        $now = now();

        $this->workOrderRepository->update($workOrder, [
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
        ]);

        $workOrder = $workOrder->fresh();

        $this->resumeSlaIfOnHold($workOrder);
        $workOrder = $workOrder->fresh();

        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'changed_by' => Auth::id(),
            'comments' => null,
            'created_at' => $now,
        ]);

        $fresh = $workOrder->fresh();
        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_RESUMED,
            $fresh,
            ['status' => (int) $prevStatus],
            ['status' => (int) $fresh->status]
        );

        WorkOrderNotifier::resumed($fresh);

        return $fresh;
    }

    /**
     * Resume SLA timer if work order was on hold.
     * Calculates frozen minutes and adjusts target_response_at and target_resolution_at.
     */
    private function resumeSlaIfOnHold(WorkOrder $workOrder): void
    {
        // A PPM hold under CC-23 keeps its own minutes (PpmHoldService).
        if (app(PpmHoldService::class)->endOnLeavingHold($workOrder)) {
            return;
        }

        if (! $workOrder->on_hold_started_at) {
            return; // Was not on hold, nothing to resume
        }

        $freezeStartedAt = $workOrder->on_hold_started_at->copy();
        $frozenMinutes = (int) $workOrder->on_hold_started_at->diffInMinutes(now(), true);
        $currentFrozenMinutes = $workOrder->sla_frozen_minutes ?? 0;
        $totalFrozenMinutes = $currentFrozenMinutes + $frozenMinutes;

        // Adjust target dates by adding frozen minutes
        $updates = [
            'sla_frozen_minutes' => $totalFrozenMinutes,
            'on_hold_started_at' => null, // Clear on-hold start time
        ];

        if ($workOrder->target_response_at) {
            $updates['target_response_at'] = $workOrder->target_response_at->copy()->addMinutes($frozenMinutes);
        }

        if ($workOrder->target_resolution_at) {
            $updates['target_resolution_at'] = $workOrder->target_resolution_at->copy()->addMinutes($frozenMinutes);
        }

        $this->workOrderRepository->update($workOrder, $updates);

        $fresh = $workOrder->fresh();
        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_SLA_RESUMED,
            $fresh,
            null,
            null,
            [
                'freeze_started_at' => $freezeStartedAt->toIso8601String(),
                'freeze_ended_at' => now()->toIso8601String(),
                'frozen_minutes' => $frozenMinutes,
                'total_frozen_minutes' => $totalFrozenMinutes,
            ],
        );
    }

    /**
     * Close corrective work order (from pending_review).
     */
    public function close(WorkOrder $workOrder): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::CLOSE, fn (WorkOrder $locked) => $this->applyClose($locked));
    }

    private function applyClose(WorkOrder $workOrder): WorkOrder
    {
        $prevStatus = $workOrder->status;

        // Resume SLA if was on hold before status change
        $wasOnHold = $workOrder->status === WorkOrderStatusEnum::ON_HOLD;

        $this->workOrderRepository->update($workOrder, [
            'status' => WorkOrderStatusEnum::CLOSED,
            'closed_at' => now(),
        ]);

        $workOrder = $workOrder->fresh();

        // Resume SLA if was on hold (final resume before closing)
        if ($wasOnHold) {
            $this->resumeSlaIfOnHold($workOrder);
            $workOrder = $workOrder->fresh();
        }

        // Create status history entry
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::CLOSED,
            'changed_by' => Auth::id(),
            'comments' => null,
            'created_at' => now(),
        ]);

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_CLOSED,
            $workOrder,
            ['status' => (int) $prevStatus],
            ['status' => (int) $workOrder->status]
        );

        WorkOrderNotifier::closed($workOrder);

        return $workOrder;
    }

    /**
     * Set target_response_at and target_resolution_at (see SlaLookup).
     */
    private function setSlaTargets(WorkOrder $workOrder, ?\DateTimeInterface $from = null): void
    {
        // P1-29 (WO-05, INT-10): site SLA, else the company default, else no targets.
        // Old targets never stay behind when the SLA no longer applies.
        $targets = SlaLookup::targets($workOrder, $from);

        if ($targets['target_response_at'] === null && $workOrder->target_response_at === null
            && $workOrder->target_resolution_at === null) {
            return;
        }

        $this->workOrderRepository->update($workOrder, $targets);
    }

    /**
     * Create a spare parts request linked to a work order.
     *
     * @param  \App\Models\WorkOrder $workOrder
     * @param  array $data
     * Kept as a "requested" part of the one list (CC-46); the endpoint and its answer are unchanged.
     *
     * @return \App\Models\WorkOrderPart
     */
    public function createSparePartsRequest(WorkOrder $workOrder, array $data): WorkOrderPart
    {
        // Set work_order_id directly
        $data['work_order_id'] = $workOrder->id;

        // Set requested_by if not provided
        if (! isset($data['requested_by'])) {
            $data['requested_by'] = Auth::id();
        }

        // Set requested_at if not provided
        if (! isset($data['requested_at'])) {
            $data['requested_at'] = now();
        }

        $data['description'] = $data['part_name'];
        $data['asset_id'] = $workOrder->asset_id;
        $data['status'] = \App\Enums\WorkOrderPartStatusEnum::REQUESTED;
        unset($data['part_name']);
        $request = WorkOrderPart::create($data);

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_SPARE_PARTS_REQUESTED,
            $workOrder->fresh(),
            null,
            null,
            [
                'spare_parts_request_id' => $request->id,
                'part_name' => $request->part_name,
                'quantity' => $request->quantity,
                'reason' => $request->reason,
                'estimated_delivery' => $request->estimated_delivery,
            ]
        );

        WorkOrderNotifier::sparePartsRequested($workOrder, $request, (int) $request->requested_by);

        return $request;
    }

    /**
     * @param  \App\Models\WorkOrder  $model
     */
    public function update($model, array $data)
    {
        $before = $model->fresh()->systemLogSnapshot();

        // P1-31 (D1): service_type and maintenance_category are history only.
        unset($data['service_type'], $data['maintenance_category']);

        // P1-29 (WO-04c) + P1-31: the category belongs to one department, so a new department
        // without a category of its own clears it.
        $departmentId = (int) ($data['department_id'] ?? $model->department_id);
        $categoryId = array_key_exists('department_category_id', $data) ? $data['department_category_id'] : $model->department_category_id;
        if ($categoryId !== null && ! DepartmentCategory::query()->whereKey($categoryId)->where('department_id', $departmentId)->exists()) {
            $data['department_category_id'] = null;
        }

        $slaKeysBefore = array_map('intval', $model->only(['site_id', 'department_id', 'priority']));

        /** @var WorkOrder $workOrder */
        $workOrder = DB::transaction(function () use ($model, $data, $slaKeysBefore) {
            /** @var WorkOrder $workOrder */
            $workOrder = parent::update($model, $data);

            // P1-29 (WO-04a): a new site, department or priority means new SLA targets,
            // still counted from when the request was raised.
            // (The repository returns a fresh copy, so compare against the values before the save.)
            $slaKeysAfter = array_map('intval', $workOrder->only(['site_id', 'department_id', 'priority']));
            if ($slaKeysAfter !== $slaKeysBefore) {
                $this->setSlaTargets($workOrder, $workOrder->created_at);
            }

            return $workOrder;
        });
        $workOrder = $workOrder->fresh();
        [$old, $new] = $this->systemLogService->diffAttributeSnapshots($before, $workOrder->systemLogSnapshot());
        if ($old !== [] || $new !== []) {
            $this->systemLogService->recordForSubject(
                SystemLogAction::WORK_ORDER_UPDATED,
                $workOrder,
                $old,
                $new
            );
        }

        if ((int) $workOrder->department_id !== $slaKeysBefore['department_id']) {
            WorkOrderNotifier::movedToDepartment($workOrder);
        }

        return $workOrder;
    }

    /**
     * @param  \App\Models\WorkOrder  $model
     */
    /**
     * A9: takes a trial or duplicate request out of the lists and the reports. Refused while parts
     * issued on it are still out, or the stock would be wrong.
     */
    public function remove(WorkOrder $workOrder, string $reason): void
    {
        DB::transaction(function () use ($workOrder, $reason): void {
            WorkOrder::query()->whereKey($workOrder->id)->lockForUpdate()->firstOrFail();

            // A part fitted without being issued never left a store.
            $issued = $workOrder->parts()->where(fn ($query) => $query
                ->where('status', WorkOrderPartStatusEnum::ISSUED)
                ->orWhere(fn ($used) => $used->where('status', WorkOrderPartStatusEnum::USED)->whereNotNull('issued_at')))->exists();
            if ($issued) {
                throw ValidationException::withMessages(['reason' => [__('messages.corrective.parts_still_out')]]);
            }

            $before = $workOrder->fresh()->systemLogSnapshot();
            parent::delete($workOrder);
            $this->systemLogService->recordForSubject(SystemLogAction::WORK_ORDER_DELETED, $workOrder, $before, ['deletion_reason' => $reason]);
        });
    }

    /**
     * Get all spare parts requests for a work order.
     *
     * @param  \App\Models\WorkOrder $workOrder
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getSparePartsRequests(WorkOrder $workOrder)
    {
        return WorkOrderPart::where('work_order_id', $workOrder->id)
            ->whereNotNull('requested_at')
            ->with('requestedByUser')
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
