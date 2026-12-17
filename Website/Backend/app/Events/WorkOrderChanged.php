<?php

namespace App\Events;

use App\Models\WorkOrder;
use App\Support\WorkOrderAudience;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * PERF-FE-06: a work order was created, changed or deleted. It goes to the private user channel
 * of every user who may see the work order (the P1-32 rule in {@see \App\Support\WorkOrderVisibility}),
 * so their open lists and pages refresh without waiting. When the department changed, the users of
 * the old department hear it too, so the work order leaves their lists.
 *
 * Queued (not sent during the request) and carries only plain values, so a deleted work order
 * can still be announced. The payload says which work order and its new state, nothing more:
 * the web reloads the data through the normal API, which applies the same rule again.
 */
class WorkOrderChanged implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;

    public const CREATED = 'created';

    public const UPDATED = 'updated';

    public const DELETED = 'deleted';

    /** Sent only after the database transaction that changed the work order commits. */
    public bool $afterCommit = true;

    public function __construct(
        public int $workOrderId,
        public int $workOrderType,
        public ?int $siteId,
        public ?int $departmentId,
        public ?int $previousDepartmentId,
        public ?int $status,
        public string $change,
    ) {
    }

    public static function fromModel(WorkOrder $workOrder, string $change): self
    {
        $previousDepartmentId = null;
        if ($change === self::UPDATED && $workOrder->wasChanged('department_id')) {
            $original = $workOrder->getOriginal('department_id');
            $previousDepartmentId = $original === null ? null : (int) $original;
        }

        return new self(
            (int) $workOrder->id,
            (int) $workOrder->work_order_type,
            $workOrder->site_id === null ? null : (int) $workOrder->site_id,
            $workOrder->department_id === null ? null : (int) $workOrder->department_id,
            $previousDepartmentId,
            $workOrder->status === null ? null : (int) $workOrder->status,
            $change,
        );
    }

    /**
     * Live updates are a nicety: if Reverb or the queue is down the error is reported and the
     * change itself goes through; the pages still load fresh data when opened.
     */
    public static function broadcastSafely(WorkOrder $workOrder, string $change): void
    {
        // A plain statement, not an arrow function: broadcast() sends when its PendingBroadcast
        // is destroyed, which must happen inside rescue() for the error to be caught.
        rescue(function () use ($workOrder, $change): void {
            broadcast(self::fromModel($workOrder, $change));
        }, null, true);
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $userIds = WorkOrderAudience::userIds($this->siteId, $this->departmentId);
        if ($this->previousDepartmentId !== null) {
            $userIds = array_values(array_unique([
                ...$userIds,
                ...WorkOrderAudience::userIds($this->siteId, $this->previousDepartmentId),
            ]));
        }

        return array_map(
            fn (int $userId): PrivateChannel => new PrivateChannel('App.Models.User.'.$userId),
            $userIds,
        );
    }

    public function broadcastAs(): string
    {
        return 'WorkOrderChanged';
    }

    /**
     * @return array{work_order: array{id: int, work_order_type: int, status: int|null, change: string}}
     */
    public function broadcastWith(): array
    {
        return [
            'work_order' => [
                'id' => $this->workOrderId,
                'work_order_type' => $this->workOrderType,
                'status' => $this->status,
                'change' => $this->change,
            ],
        ];
    }
}
