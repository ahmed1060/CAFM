<?php

namespace App\Services;

use App\Enums\PpmHoldReasonEnum;
use App\Enums\SystemLogAction;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Events\NotificationEvent;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderMedia;
use App\Models\WorkOrderStatusHistory;
use App\Repositories\WorkOrderRepository;
use App\Rules\AssignableTechnicianRule;
use App\Support\SlaLookup;
use App\Support\WorkOrderNotifier;
use App\Support\WorkOrderTransitions;
use App\Support\WorkOrderVisibility;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
                            title: ['en' => 'New work order assigned', 'ar' => 'تم إسناد أمر عمل جديد إليك'],
                            content: WorkOrderNotifier::assignedText($workOrder),
                            reference: $workOrder
                        ));
                    }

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
     * No event per order: P1-32 (FRM-16) sends one digest per site and department after each
     * generator run instead (PpmGenerationDigest).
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

        // For SLA tracking (Open PPM): treat assignment as responded when first technician is assigned.
        if (! $workOrder->responded_at) {
            $updates['responded_at'] = now();
        }

        $this->workOrderRepository->update($workOrder, $updates);

        // Create or update assignment record (single record per work order)
        WorkOrderAssignment::put((int) $workOrder->id, [
            'assigned_to' => $assignedToUserId,
            'assigned_by' => $assignedByUserId,
            'remarks' => null,
        ]);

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

        // Step 5.3: giving a PPM to a technician left no line.
        $this->systemLogService->recordForSubject(
            $prevAssignedTo === null ? SystemLogAction::WORK_ORDER_ASSIGNED : SystemLogAction::WORK_ORDER_REASSIGNED,
            $workOrder,
            ['assigned_to' => $prevAssignedTo !== null ? (int) $prevAssignedTo : null, 'status' => (int) $prevStatus],
            ['assigned_to' => $assignedToUserId, 'status' => $status],
            ['assigned_by' => $assignedByUserId],
        );

        $receiver = User::find($assignedToUserId);
        $sender = User::find($assignedByUserId);

        if ($receiver && $sender) {
            event(new NotificationEvent(
                receiver: $receiver,
                sender: $sender,
                title: ['en' => 'Work order assigned', 'ar' => 'تم إسناد أمر عمل إليك'],
                content: WorkOrderNotifier::assignedText($workOrder, $onHold),
                reference: $workOrder
            ));
        }

        $fresh = $workOrder->fresh();
        // P1-35 (FRM-17): the technician taken off hears about it too.
        WorkOrderNotifier::technicianRemoved($fresh, $prevAssignedTo !== null ? (int) $prevAssignedTo : null, $assignedByUserId);

        return $fresh;
    }

    /**
     * P1-32 (plan 1.D step B5): a PPM plan moved to another department (or category), so its
     * open PPM work orders follow it.
     *
     * - Every open order takes the plan's department and category.
     * - The technician stays only if they work in the new department. Otherwise they are taken
     *   off it (CC-28: the order asks for a new technician, and one on hold stays on hold) and told.
     * - Each changed order gets a system log entry.
     *
     * @return array{moved: int, unassigned: int}
     */
    public function followPlanDepartment(PpmPlan $plan, ?User $actor = null): array
    {
        $moved = 0;
        $unassigned = 0;

        $orders = WorkOrder::query()
            ->where('ppm_plan_id', $plan->id)
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->whereNull('completed_at')
            ->get();

        foreach ($orders as $order) {
            $departmentId = $plan->department_id !== null ? (int) $plan->department_id : null;
            $categoryId = $plan->department_category_id !== null ? (int) $plan->department_category_id : null;

            $orderDepartmentId = $order->department_id !== null ? (int) $order->department_id : null;
            $orderCategoryId = $order->department_category_id !== null ? (int) $order->department_category_id : null;
            if ($orderDepartmentId === $departmentId && $orderCategoryId === $categoryId) {
                continue;
            }

            $technician = $order->assigned_to !== null ? User::query()->find($order->assigned_to) : null;
            $keepTechnician = $technician === null
                || $departmentId === null
                || in_array($departmentId, $technician->getAssignedDepartmentIds(), true);

            DB::transaction(function () use ($order, $departmentId, $categoryId, $keepTechnician, $actor, $technician) {
                $locked = WorkOrder::query()->lockForUpdate()->find($order->id);
                if ($locked === null) {
                    return;
                }
                $before = $locked->systemLogSnapshot();

                $updates = ['department_id' => $departmentId, 'department_category_id' => $categoryId];

                if (! $keepTechnician) {
                    $updates += $this->takeTechnicianOff($locked, 'plan_moved_department', $actor?->id);
                }

                $this->workOrderRepository->update($locked, $updates);
                $after = $locked->fresh();

                [$old, $new] = $this->systemLogService->diffAttributeSnapshots($before, $after->systemLogSnapshot());
                $this->systemLogService->recordForSubject(
                    SystemLogAction::WORK_ORDER_UPDATED,
                    $after,
                    $old,
                    $new,
                    ['reason' => 'ppm_plan_department_changed', 'ppm_plan_id' => $after->ppm_plan_id],
                    $actor?->id,
                );

                if (! $keepTechnician && $technician !== null && $actor !== null) {
                    event(new NotificationEvent(
                        receiver: $technician,
                        sender: $actor,
                        title: ['en' => 'Work order unassigned', 'ar' => 'تم إلغاء إسناد أمر عمل إليك'],
                        content: [
                            'en' => 'Work order '.$after->wo_number.' moved to another department and is no longer assigned to you.',
                            'ar' => 'تم نقل أمر العمل '.$after->wo_number.' إلى قسم آخر ولم يعد مسندًا إليك.',
                        ],
                        reference: $after
                    ));
                }
            });

            $moved++;
            if (! $keepTechnician) {
                $unassigned++;
            }
        }

        return ['moved' => $moved, 'unassigned' => $unassigned];
    }

    /**
     * P1-34 (INT-09): when a technician leaves a site, is suspended, deactivated or deleted, or
     * stops being a technician, their open work orders go back to the queue: Submitted, nobody
     * assigned, with a history row and a system log entry. CC-28: they ask for a new technician
     * until they get one, and work on hold stays on hold with its time as it was.
     *
     * @param  int[]|null  $siteIds  only orders at these sites; null means every site
     * @return int number of orders returned to the queue
     */
    public function returnAssignedOrdersToQueue(User $technician, ?array $siteIds, string $reason, ?User $actor = null): int
    {
        if ($siteIds === []) {
            return 0;
        }

        $orders = WorkOrder::query()
            ->where('assigned_to', $technician->id)
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->whereNull('completed_at')
            ->when($siteIds !== null, fn ($query) => $query->whereIn('site_id', $siteIds))
            ->pluck('id');

        $returned = 0;
        foreach ($orders as $orderId) {
            $done = DB::transaction(function () use ($orderId, $technician, $reason, $actor) {
                $locked = WorkOrder::query()->lockForUpdate()->find($orderId);
                if ($locked === null
                    || (int) $locked->assigned_to !== (int) $technician->id
                    || (int) $locked->status === WorkOrderStatusEnum::CLOSED) {
                    return false;
                }
                $before = $locked->systemLogSnapshot();

                $this->workOrderRepository->update($locked, $this->takeTechnicianOff($locked, $reason, $actor?->id));
                $after = $locked->fresh();

                [$old, $new] = $this->systemLogService->diffAttributeSnapshots($before, $after->systemLogSnapshot());
                $this->systemLogService->recordForSubject(
                    SystemLogAction::WORK_ORDER_UPDATED,
                    $after,
                    $old,
                    $new,
                    ['reason' => $reason, 'technician_id' => (int) $technician->id],
                    $actor?->id,
                );

                return true;
            });

            if ($done) {
                $returned++;
            }
        }

        return $returned;
    }

    /** @var array<string, string> */
    public const QUEUE_REASONS = [
        'technician_left_site' => 'the technician no longer works at this site.',
        'technician_not_active' => 'the technician\'s account is no longer active.',
        'technician_deleted' => 'the technician\'s account was deleted.',
        'technician_role_changed' => 'the user is no longer a technician.',
        'plan_moved_department' => 'the PPM plan moved to another department.',
    ];

    /**
     * CC-28: the system takes the technician off an open order. Work on hold stays on hold, its hold
     * and stopped time untouched; any other work goes back to Submitted. Writes the history and
     * returns the values to save on the order (the caller holds the row lock).
     *
     * @return array<string, mixed>
     */
    private function takeTechnicianOff(WorkOrder $workOrder, string $reason, ?int $actorId): array
    {
        $onHold = (int) $workOrder->status === WorkOrderStatusEnum::ON_HOLD;
        $status = $onHold ? WorkOrderStatusEnum::ON_HOLD : WorkOrderStatusEnum::SUBMITTED;

        if ($onHold) {
            app(PpmHoldService::class)->technicianRemoved($workOrder);
        }

        WorkOrderAssignment::query()->where('work_order_id', $workOrder->id)->delete();
        WorkOrderStatusHistory::create([
            'work_order_id' => $workOrder->id,
            'status' => $status,
            // With nobody signed in (a console command), the hidden System account signs the history row.
            'changed_by' => $actorId ?? User::systemAccountId(),
            'comments' => 'Unassigned: '.self::QUEUE_REASONS[$reason],
            'created_at' => now(),
        ]);

        return [
            'assigned_to' => null,
            'status' => $status,
            'technician_unavailable_at' => now(),
            'technician_unavailable_reason' => $reason,
            'unavailable_technician_id' => $workOrder->assigned_to,
        ];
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
                title: ['en' => 'Work order assigned', 'ar' => 'تم إسناد أمر عمل إليك'],
                content: WorkOrderNotifier::assignedText($fresh),
                reference: $fresh
            ));
        }
        WorkOrderNotifier::technicianRemoved($fresh, $prevAssignedTo !== null ? (int) $prevAssignedTo : null, $assignedByUserId);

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

        WorkOrderNotifier::closed($workOrder);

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

        WorkOrderNotifier::pendingReview($workOrder);

        return $workOrder;
    }

    /**
     * Set open PPM work order on hold (mirrors corrective: SLA freeze via on_hold_started_at).
     */
    /**
     * Put an open PPM on hold. With a plan, the hold follows CC-23 (PpmHoldService): a spare part
     * stops the time at once, any other reason only once a supervisor approves. $reasonCode is
     * one of PpmHoldReasonEnum; a call without one (the old free-text hold) counts as "other".
     */
    public function setOnHoldOpenPpm(WorkOrder $workOrder, string $reason, string $onHoldComments, ?string $reasonCode = null, ?\Carbon\Carbon $expectedUntil = null): WorkOrder
    {
        return WorkOrderTransitions::run($workOrder, WorkOrderTransitions::HOLD, fn (WorkOrder $locked) => $this->applySetOnHoldOpenPpm($locked, $reason, $onHoldComments, $reasonCode, $expectedUntil));
    }

    private function applySetOnHoldOpenPpm(WorkOrder $workOrder, string $reason, string $onHoldComments, ?string $reasonCode = null, ?\Carbon\Carbon $expectedUntil = null): WorkOrder
    {
        $this->assertEligibleOpenPpmWorkOrder($workOrder);

        if ($workOrder->completed_at !== null
            || in_array($workOrder->status, [WorkOrderStatusEnum::CLOSED, WorkOrderStatusEnum::PENDING_REVIEW], true)) {
            $this->throwValidationException('This work order cannot be set on hold in its current state.');
        }

        $prevStatus = $workOrder->status;
        $now = now();
        $holdRules = PpmHoldService::appliesTo($workOrder);
        $reasonCode ??= PpmHoldReasonEnum::OTHER;

        $this->workOrderRepository->update($workOrder, [
            'status' => WorkOrderStatusEnum::ON_HOLD,
            'on_hold_reason' => $reason,
        ] + ($holdRules ? [] : ['on_hold_started_at' => $now]));

        $hold = $holdRules
            ? app(PpmHoldService::class)->start($workOrder->fresh(), $reasonCode, $onHoldComments, $expectedUntil, (int) $prevStatus, $now)
            : null;

        $workOrder = $workOrder->fresh();

        $assignment = $workOrder->assignment;
        if ($assignment) {
            $assignment->update(['on_hold_comments' => $onHoldComments]);
        } else {
            WorkOrderAssignment::put($workOrder->id, [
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
            array_filter([
                'reason' => $reason,
                'remarks' => $onHoldComments,
                'reason_code' => $hold?->reason,
                'expected_until' => $hold?->expected_until?->toIso8601String(),
                'needs_approval' => $hold?->needs_approval,
            ], fn ($v) => $v !== null)
        );

        if (! $holdRules) {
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
        }

        WorkOrderNotifier::onHold($fresh, $reason);
        if ($hold?->needs_approval) {
            WorkOrderNotifier::ppmHoldNeedsDecision(
                $fresh,
                PpmHoldReasonEnum::label($hold->reason)['en'],
                PpmHoldReasonEnum::label($hold->reason)['ar'],
            );
        } elseif ($hold !== null) {
            WorkOrderNotifier::ppmHoldStoppedTime($fresh, $hold->expected_until);
        }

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

        WorkOrderNotifier::resumed($fresh);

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

        // P1-34 (CLS-08): a PPM work order needs at least one checklist task to be completed.
        if ($tasks->isEmpty()) {
            $this->throwValidationException('This PPM work order has no checklist tasks. Add a checklist that covers this asset to its PPM plan first.');
        }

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
        // A PPM hold under CC-23 keeps its own minutes (PpmHoldService).
        if (app(PpmHoldService::class)->endOnLeavingHold($workOrder)) {
            return;
        }

        if (! $workOrder->on_hold_started_at) {
            return;
        }

        $freezeStartedAt = $workOrder->on_hold_started_at->copy();
        $frozenMinutes = (int) $workOrder->on_hold_started_at->diffInMinutes(now(), true);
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
                WorkOrderAssignment::put($workOrder->id, [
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

        WorkOrderNotifier::onHold($workOrder->fresh(), $reason);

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

        WorkOrderNotifier::closed($workOrder);

        return $workOrder;
    }

    /**
     * Set target_response_at and target_resolution_at (see SlaLookup).
     */
    private function setSlaTargets(WorkOrder $workOrder): void
    {
        // P1-29: site SLA, else the company default SLA, else no targets.
        $targets = SlaLookup::targets($workOrder);
        if ($targets['target_response_at'] === null) {
            return;
        }

        $this->workOrderRepository->update($workOrder, $targets);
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
    public function bulkOpenPpm(array $ids, string $action, ?int $assignedTo, int $actorId, ?array $allowedSiteIds, ?User $actor = null): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $succeeded = [];
        $failed = [];
        $validTechnicianBySiteAndDepartment = [];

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

            if ($actor !== null && ! WorkOrderVisibility::canSeeDepartment($actor, $workOrder)) {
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
                $key = ($workOrder->site_id ?? 0).':'.($workOrder->department_id ?? 0);
                $validTechnician = $validTechnicianBySiteAndDepartment[$key] ??= AssignableTechnicianRule::passes($assignedTo, $workOrder);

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

    /** Step 5.3: deleting a PPM work order left no line. */
    public function delete($model, bool $force_delete = false)
    {
        DB::transaction(function () use ($model, $force_delete): void {
            $before = $model->systemLogSnapshot();
            parent::delete($model, $force_delete);
            $this->systemLogService->recordForSubject(SystemLogAction::WORK_ORDER_DELETED, $model, $before);
        });
    }
}
