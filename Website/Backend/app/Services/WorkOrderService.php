<?php

namespace App\Services;

use App\Enums\SystemLogAction;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Events\NotificationEvent;
use App\Events\WorkOrderCreated;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\SiteServiceSla;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderMedia;
use App\Models\WorkOrderStatusHistory;
use App\Repositories\WorkOrderRepository;
use App\Support\ActiveExists;
use App\Support\WorkOrderTransitions;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WorkOrderService extends BaseService
{
    public function __construct(
        private WorkOrderRepository $workOrderRepository,
        private WorkOrderPhotoAttachmentService $workOrderPhotoAttachment,
        private SystemLogService $systemLogService
    ) {
        parent::__construct($workOrderRepository);
    }

    /**
     * Create a new work order with wo_number and SLA targets.
     *
     * @param  array $data
     * @return \App\Models\WorkOrder
     */
    public function create($data)
    {
        $data['status'] = WorkOrderStatusEnum::SUBMITTED;

        $attempts = 5;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $data['wo_number'] = WorkOrder::generateNextWoNumber($attempt > 1);

            try {
                // P1-25 (BE-04): the order, its SLA targets and its first history row are saved together.
                return DB::transaction(function () use ($data) {
                    /** @var WorkOrder $workOrder */
                    $workOrder = parent::create($data);

                    $this->setSlaTargets($workOrder);

                    $workOrder = $workOrder->fresh();

                    // Create initial status history entry for SUBMITTED
                    WorkOrderStatusHistory::create([
                        'work_order_id' => $workOrder->id,
                        'status' => WorkOrderStatusEnum::SUBMITTED,
                        'changed_by' => $workOrder->created_by,
                        'comments' => 'Work order created',
                        'created_at' => $workOrder->created_at,
                    ]);

                    $creator = User::find($workOrder->created_by);
                    $assignee = $workOrder->assigned_to ? User::find($workOrder->assigned_to) : null;

                    if ($assignee && $creator) {
                        event(new NotificationEvent(
                            receiver: $assignee,
                            sender: $creator,
                            title: 'New work order assigned',
                            content: 'You have been assigned work order ' . $workOrder->wo_number,
                            reference: $workOrder
                        ));
                    }

                    event(new WorkOrderCreated($workOrder, $creator));

                    $this->systemLogService->recordForSubject(
                        SystemLogAction::WORK_ORDER_CREATED,
                        $workOrder,
                        null,
                        $workOrder->systemLogSnapshot(),
                        [
                            'stream' => ((int) $workOrder->work_order_type) === WorkOrderTypeEnum::PPM ? 'ppm' : 'general',
                        ]
                    );

                    return $workOrder;
                });
            } catch (QueryException $exception) {
                $isLastAttempt = $attempt === $attempts;
                if ($isLastAttempt || ! WorkOrder::isDuplicateWoNumberQueryException($exception)) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Failed to create work order with a unique wo_number.');
    }

    /**
     * P1-26 (BE-05): create one scheduled PPM work order with its checklist tasks, its first
     * history row and its system log entry, all in one transaction. A clash on wo_number is
     * retried with a fresh number. A clash on the PPM cycle index (same plan, asset and due
     * date) is thrown to the caller, which treats it as a real duplicate.
     *
     * No WorkOrderCreated event is fired here: who hears about new PPM orders is P1-32 (FRM-16).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $maintenanceTaskSyncData
     */
    public function createPpm(array $data, array $maintenanceTaskSyncData = []): WorkOrder
    {
        $data['status'] = WorkOrderStatusEnum::SUBMITTED;
        $data['work_order_type'] = WorkOrderTypeEnum::PPM;

        $attempts = 5;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $data['wo_number'] = WorkOrder::generateNextWoNumber($attempt > 1);

            try {
                return DB::transaction(function () use ($data, $maintenanceTaskSyncData) {
                    /** @var WorkOrder $workOrder */
                    $workOrder = parent::create($data);

                    if ($maintenanceTaskSyncData !== []) {
                        $workOrder->maintenanceTasks()->attach($maintenanceTaskSyncData);
                    }

                    WorkOrderStatusHistory::create([
                        'work_order_id' => $workOrder->id,
                        'status' => WorkOrderStatusEnum::SUBMITTED,
                        'changed_by' => $workOrder->created_by,
                        'comments' => 'Scheduled PPM work order created',
                        'created_at' => $workOrder->created_at,
                    ]);

                    $this->systemLogService->recordForSubject(
                        SystemLogAction::WORK_ORDER_CREATED,
                        $workOrder,
                        null,
                        $workOrder->systemLogSnapshot(),
                        [
                            'stream' => 'ppm',
                            'source' => 'ppm_generator',
                            'ppm_plan_id' => $workOrder->ppm_plan_id,
                        ]
                    );

                    return $workOrder;
                });
            } catch (QueryException $exception) {
                $isLastAttempt = $attempt === $attempts;
                if ($isLastAttempt || ! WorkOrder::isDuplicateWoNumberQueryException($exception)) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Failed to create PPM work order with a unique wo_number.');
    }

    /**
     * Assign work order to a technician.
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
        // P1-25: assigning an order on hold ends the hold, so the SLA freeze is closed first.
        if ($workOrder->status === WorkOrderStatusEnum::ON_HOLD) {
            $this->resumeSlaIfOnHold($workOrder);
            $workOrder = $workOrder->fresh();
        }

        $prevAssignedTo = $workOrder->assigned_to;
        $prevStatus = $workOrder->status;

        $updates = [
            'assigned_to' => $assignedToUserId,
            'status' => WorkOrderStatusEnum::ASSIGNED,
        ];

        // For SLA tracking (Open PPM): treat assignment as responded when first technician is assigned.
        if (! $workOrder->responded_at) {
            $updates['responded_at'] = now();
        }

        $this->workOrderRepository->update($workOrder, $updates);

        // Create or update assignment record (single record per work order)
        $assignment = WorkOrderAssignment::firstOrNew(['work_order_id' => $workOrder->id]);
        $assignment->fill([
            'assigned_to' => $assignedToUserId,
            'assigned_by' => $assignedByUserId,
            'remarks' => null,
        ]);
        $assignment->save();

        // Create status history entry
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::ASSIGNED,
            'changed_by' => $assignedByUserId,
            'comments' => null,
            'created_at' => now(),
        ]);

        $receiver = User::find($assignedToUserId);
        $sender = User::find($assignedByUserId);

        if ($receiver && $sender) {
            event(new NotificationEvent(
                receiver: $receiver,
                sender: $sender,
                title: 'Work order assigned',
                content: 'You have been assigned work order ' . $workOrder->wo_number,
                reference: $workOrder
            ));
        }

        return $workOrder->fresh();
    }

    /**
     * Reassign work order to another technician.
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
            $assignment = WorkOrderAssignment::create([
                'work_order_id' => $workOrder->id,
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

        return $fresh;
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

        $updates = ['status' => WorkOrderStatusEnum::RESPONDING];
        if (! $workOrder->responded_at) {
            $updates['responded_at'] = now();
        }
        $this->workOrderRepository->update($workOrder, $updates);

        $workOrder = $workOrder->fresh();

        // Create status history entry
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::RESPONDING,
            'changed_by' => Auth::id() ?? $workOrder->assigned_to,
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

        $updates = [
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'started_at' => now(),
        ];
        if (! $workOrder->responded_at) {
            $updates['responded_at'] = now();
        }
        $this->workOrderRepository->update($workOrder, $updates);

        $workOrder = $workOrder->fresh();

        // Create status history entry
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'changed_by' => Auth::id() ?? $workOrder->assigned_to,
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
     * Attach photos from tmp paths (same flow as corrective work orders).
     */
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
     * Complete an open PPM work order (all checklist tasks + media enforced).
     * Sets status CLOSED and updates ppm_plan.last_completed.
     */
    public function completeOpenPpm(WorkOrder $workOrder, ?string $notes = null): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::COMPLETE_OPEN_PPM, fn (WorkOrder $locked) => $this->applyCompleteOpenPpm($locked, $notes));
    }

    private function applyCompleteOpenPpm(WorkOrder $workOrder, ?string $notes = null): WorkOrder
    {
        $this->assertEligibleOpenPpmWorkOrder($workOrder);
        $this->assertOpenPpmCompletionRequirements($workOrder);

        $prevStatus = $workOrder->status;

        $wasOnHold = $workOrder->status === WorkOrderStatusEnum::ON_HOLD;
        $now = now();

        $this->workOrderRepository->update($workOrder, [
            'status' => WorkOrderStatusEnum::CLOSED,
            'completed_at' => $now,
            'closed_at' => $now,
        ]);

        $workOrder = $workOrder->fresh();

        if ($wasOnHold) {
            $this->resumeSlaIfOnHold($workOrder);
            $workOrder = $workOrder->fresh();
        }

        $completionComments = $notes !== null && $notes !== '' ? $notes : null;

        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::CLOSED,
            'changed_by' => Auth::id() ?? $workOrder->assigned_to,
            'comments' => $completionComments,
            'created_at' => $now,
        ]);

        if ($workOrder->ppm_plan_id && $workOrder->completed_at) {
            PpmPlan::where('id', $workOrder->ppm_plan_id)->update([
                'last_completed' => $workOrder->completed_at->toDateString(),
            ]);
        }

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_OPEN_PPM_COMPLETED,
            $workOrder,
            ['status' => (int) $prevStatus],
            ['status' => (int) $workOrder->status],
            $notes !== null && $notes !== '' ? ['notes' => $notes] : null
        );

        return $workOrder;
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
        $prevStatus = $workOrder->status;

        $wasOnHold = $workOrder->status === WorkOrderStatusEnum::ON_HOLD;

        $this->workOrderRepository->update($workOrder, [
            'status' => WorkOrderStatusEnum::PENDING_REVIEW,
            'completed_at' => now(),
        ]);

        $workOrder = $workOrder->fresh();

        if ($wasOnHold) {
            $this->resumeSlaIfOnHold($workOrder);
            $workOrder = $workOrder->fresh();
        }

        $completionComments = $notes !== null && $notes !== '' ? $notes : null;

        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::PENDING_REVIEW,
            'changed_by' => Auth::id() ?? $workOrder->assigned_to,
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

        return $workOrder;
    }

    /**
     * Set open PPM work order on hold (mirrors corrective: SLA freeze via on_hold_started_at).
     */
    public function setOnHoldOpenPpm(WorkOrder $workOrder, string $reason, string $onHoldComments): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::HOLD, fn (WorkOrder $locked) => $this->applySetOnHoldOpenPpm($locked, $reason, $onHoldComments));
    }

    private function applySetOnHoldOpenPpm(WorkOrder $workOrder, string $reason, string $onHoldComments): WorkOrder
    {
        $this->assertEligibleOpenPpmWorkOrder($workOrder);

        if ($workOrder->completed_at !== null
            || in_array($workOrder->status, [WorkOrderStatusEnum::CLOSED, WorkOrderStatusEnum::PENDING_REVIEW], true)) {
            $this->throwValidationException('This work order cannot be set on hold in its current state.');
        }

        $prevStatus = $workOrder->status;
        $now = now();

        $this->workOrderRepository->update($workOrder, [
            'status' => WorkOrderStatusEnum::ON_HOLD,
            'on_hold_reason' => $reason,
            'on_hold_started_at' => $now,
        ]);

        $workOrder = $workOrder->fresh();

        $assignment = $workOrder->assignment;
        if ($assignment) {
            $assignment->update(['on_hold_comments' => $onHoldComments]);
        } else {
            WorkOrderAssignment::create([
                'work_order_id' => $workOrder->id,
                'assigned_to' => $workOrder->assigned_to ?? Auth::id(),
                'assigned_by' => Auth::id(),
                'on_hold_comments' => $onHoldComments,
            ]);
        }

        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::ON_HOLD,
            'changed_by' => Auth::id(),
            'comments' => $onHoldComments,
            'created_at' => $now,
        ]);

        $fresh = $workOrder->fresh();
        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_OPEN_PPM_ON_HOLD,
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

        return $fresh;
    }

    /**
     * Resume an open PPM work order from ON_HOLD back to IN_PROGRESS.
     * Resumes the SLA timer and records status history + system log.
     */
    public function setOnProgressOpenPpm(WorkOrder $workOrder): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::RESUME, fn (WorkOrder $locked) => $this->applySetOnProgressOpenPpm($locked));
    }

    private function applySetOnProgressOpenPpm(WorkOrder $workOrder): WorkOrder
    {
        $this->assertEligibleOpenPpmWorkOrder($workOrder);

        if ($workOrder->status !== WorkOrderStatusEnum::ON_HOLD) {
            $this->throwValidationException('Only open PPM work orders currently on hold can be resumed to in progress.');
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
            SystemLogAction::WORK_ORDER_OPEN_PPM_RESUMED,
            $fresh,
            ['status' => (int) $prevStatus],
            ['status' => (int) $fresh->status]
        );

        return $fresh;
    }

    private function assertEligibleOpenPpmWorkOrder(WorkOrder $workOrder): void
    {
        if ($workOrder->work_order_type !== WorkOrderTypeEnum::PPM || $workOrder->ppm_plan_id === null) {
            $this->throwValidationException('This action is only for PPM work orders linked to a plan.');
        }
    }

    private function assertOpenPpmCompletionRequirements(WorkOrder $workOrder): void
    {
        if ($workOrder->completed_at !== null
            || in_array($workOrder->status, [WorkOrderStatusEnum::PENDING_REVIEW, WorkOrderStatusEnum::CLOSED], true)) {
            $this->throwValidationException('This work order cannot be completed in its current state.');
        }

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

    private function resumeSlaIfOnHold(WorkOrder $workOrder): void
    {
        if (! $workOrder->on_hold_started_at) {
            return;
        }

        $freezeStartedAt = $workOrder->on_hold_started_at->copy();
        $frozenMinutes = $workOrder->on_hold_started_at->diffInMinutes(now());
        $currentFrozenMinutes = $workOrder->sla_frozen_minutes ?? 0;
        $totalFrozenMinutes = $currentFrozenMinutes + $frozenMinutes;

        $updates = [
            'sla_frozen_minutes' => $totalFrozenMinutes,
            'on_hold_started_at' => null,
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
     * Set work order on hold with mandatory reason.
     */
    public function setOnHold(WorkOrder $workOrder, string $reason, ?string $remarks = null): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::HOLD, fn (WorkOrder $locked) => $this->applySetOnHold($locked, $reason, $remarks));
    }

    private function applySetOnHold(WorkOrder $workOrder, string $reason, ?string $remarks = null): WorkOrder
    {
        $prevStatus = $workOrder->status;

        $this->workOrderRepository->update($workOrder, [
            'status' => WorkOrderStatusEnum::ON_HOLD,
            'on_hold_reason' => $reason,
        ]);

        $workOrder = $workOrder->fresh();

        // Update assignment with on_hold_comments if remarks provided
        if ($remarks) {
            $assignment = $workOrder->assignment;
            if ($assignment) {
                $assignment->update(['on_hold_comments' => $remarks]);
            } else {
                WorkOrderAssignment::create([
                    'work_order_id' => $workOrder->id,
                    'assigned_to' => $workOrder->assigned_to ?? Auth::id(),
                    'assigned_by' => Auth::id() ?? $workOrder->created_by,
                    'on_hold_comments' => $remarks,
                ]);
            }
        }

        // Create status history entry
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::ON_HOLD,
            'changed_by' => Auth::id() ?? $workOrder->assigned_to ?? $workOrder->created_by,
            'comments' => $remarks,
            'created_at' => now(),
        ]);

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_ON_HOLD,
            $workOrder,
            ['status' => (int) $prevStatus],
            ['status' => (int) $workOrder->status],
            array_filter([
                'reason' => $reason,
                'remarks' => $remarks,
            ])
        );

        return $workOrder;
    }

    /**
     * Close work order (from pending_review).
     */
    public function close(WorkOrder $workOrder): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::CLOSE, fn (WorkOrder $locked) => $this->applyClose($locked));
    }

    private function applyClose(WorkOrder $workOrder): WorkOrder
    {
        $prevStatus = $workOrder->status;

        $this->workOrderRepository->update($workOrder, [
            'status' => WorkOrderStatusEnum::CLOSED,
            'closed_at' => now(),
        ]);

        $workOrder = $workOrder->fresh();

        // Create status history entry
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => WorkOrderStatusEnum::CLOSED,
            'changed_by' => Auth::id() ?? $workOrder->assigned_to ?? $workOrder->created_by,
            'comments' => null,
            'created_at' => now(),
        ]);

        $this->systemLogService->recordForSubject(
            SystemLogAction::WORK_ORDER_CLOSED,
            $workOrder,
            ['status' => (int) $prevStatus],
            ['status' => (int) $workOrder->status]
        );

        return $workOrder;
    }

    /**
     * Set target_response_at and target_resolution_at from SiteServiceSla.
     */
    private function setSlaTargets(WorkOrder $workOrder): void
    {
        $sla = SiteServiceSla::where('site_id', $workOrder->site_id)
            ->where('service_type', $workOrder->service_type)
            ->where('priority', $workOrder->priority)
            ->first();

        if (! $sla) {
            return;
        }

        $site = Site::find($workOrder->site_id);
        $now = Carbon::now();
        $duringHours = $this->isDuringWorkingHours($site, $now);

        if ($duringHours) {
            $responseMinutes = $sla->response_time_during_minutes;
            $resolutionMinutes = $sla->resolution_time_during_minutes;
        } else {
            $responseMinutes = $sla->response_time_after_minutes;
            $resolutionMinutes = $sla->resolution_time_after_minutes;
        }

        $this->workOrderRepository->update($workOrder, [
            'target_response_at' => $now->copy()->addMinutes($responseMinutes),
            'target_resolution_at' => $now->copy()->addMinutes($resolutionMinutes),
        ]);
    }

    /**
     * Bulk assign or delete open PPM work orders.
     * Partial success: each id is processed independently.
     *
     * @param  list<int>  $ids
     * @param  list<int>|null  $allowedSiteIds  null = no site restriction (super admin)
     * @return array{
     *     action: string,
     *     succeeded: list<int>,
     *     failed: list<array{id: int, reason: string}>
     * }
     */
    public function bulkOpenPpm(array $ids, string $action, ?int $assignedTo, int $actorId, ?array $allowedSiteIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $succeeded = [];
        $failed = [];
        $validTechnicianBySite = [];

        $workOrders = WorkOrder::query()
            ->whereIn('id', $ids)
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id')
            ->get()
            ->keyBy('id');

        foreach ($ids as $id) {
            $workOrder = $workOrders->get($id);

            if (! $workOrder) {
                $failed[] = ['id' => $id, 'reason' => 'not_found'];

                continue;
            }

            if ($allowedSiteIds !== null && ! in_array((int) $workOrder->site_id, $allowedSiteIds, true)) {
                $failed[] = ['id' => $id, 'reason' => 'forbidden'];

                continue;
            }

            if ($workOrder->completed_at !== null || (int) $workOrder->status === WorkOrderStatusEnum::CLOSED) {
                $failed[] = ['id' => $id, 'reason' => 'already_completed'];

                continue;
            }

            if ($action === 'assign' && ! $workOrder->canAssignPpmTechnician()) {
                $failed[] = ['id' => $id, 'reason' => 'assignment_expired'];

                continue;
            }

            if ($action === 'assign') {
                $siteId = $workOrder->site_id;
                $validTechnician = $validTechnicianBySite[$siteId ?? 0] ??= Validator::make(
                    ['assigned_to' => $assignedTo],
                    ['assigned_to' => ['required', ActiveExists::technician($siteId)]],
                )->passes();

                if (! $validTechnician) {
                    $failed[] = ['id' => $id, 'reason' => 'invalid_technician'];

                    continue;
                }
            }

            try {
                if ($action === 'assign') {
                    $this->assign($workOrder, (int) $assignedTo, $actorId);
                } else {
                    $this->delete($workOrder);
                }

                $succeeded[] = $id;
            } catch (\Throwable $e) {
                report($e);
                $failed[] = ['id' => $id, 'reason' => 'error'];
            }
        }

        return [
            'action' => $action,
            'succeeded' => $succeeded,
            'failed' => $failed,
        ];
    }

    private function isDuringWorkingHours(?Site $site, Carbon $when): bool
    {
        if (! $site || ! $site->working_hours_start || ! $site->working_hours_end) {
            return true;
        }

        $time = $when->format('H:i:s');
        $start = $site->working_hours_start;
        $end = $site->working_hours_end;

        if (strcmp($start, $end) <= 0) {
            return $time >= $start && $time <= $end;
        }

        return $time >= $start || $time <= $end;
    }
}
