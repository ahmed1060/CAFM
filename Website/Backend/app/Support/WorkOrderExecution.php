<?php

namespace App\Support;

use App\Models\User;
use App\Models\WorkOrder;
use App\Policies\WorkOrderPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * P1-18 (D6, D6a, D6b): checks that the caller may execute a work order and, when the
 * caller acts for the assignee, records "by X on behalf of Y" on the status history and
 * system log rows written during this request. No reason is asked for (owner decision
 * 2026-12-15).
 *
 * Bound as a scoped singleton, so the on-behalf note lives for one request only.
 */
class WorkOrderExecution
{
    /** @var array<int, array{actor_id: int, actor_name: string, assignee_id: int|null, assignee_name: string|null}> */
    private array $onBehalf = [];

    public function authorize(Request $request, WorkOrder $workOrder): void
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_if($user === null, 401);

        if ((new WorkOrderPolicy())->isAssignee($user, $workOrder)) {
            return;
        }

        abort_unless(
            Gate::forUser($user)->allows('actOnBehalf', $workOrder),
            403,
            'Only the assigned technician can act on this work order.'
        );

        $assignee = $workOrder->assigned_to !== null ? User::find($workOrder->assigned_to) : null;

        $this->onBehalf[(int) $workOrder->id] = [
            'actor_id' => (int) $user->id,
            'actor_name' => $user->full_name,
            'assignee_id' => $assignee?->id !== null ? (int) $assignee->id : null,
            'assignee_name' => $assignee?->full_name,
        ];
    }

    public function isActingOnBehalf(int $workOrderId): bool
    {
        return isset($this->onBehalf[$workOrderId]);
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     * @return array<string, mixed>|null
     */
    public function decorateLogMetadata(?string $subjectType, ?int $subjectId, ?array $metadata): ?array
    {
        if ($subjectType !== WorkOrder::class || $subjectId === null || ! $this->isActingOnBehalf($subjectId)) {
            return $metadata;
        }

        $note = $this->onBehalf[$subjectId];

        return array_merge($metadata ?? [], [
            'on_behalf_of' => $note['assignee_id'],
            'on_behalf_of_name' => $note['assignee_name'],
        ]);
    }

    public function decorateHistoryComments(int $workOrderId, ?string $comments): ?string
    {
        if (! $this->isActingOnBehalf($workOrderId)) {
            return $comments;
        }

        $note = $this->onBehalf[$workOrderId];
        $line = sprintf(
            'By %s on behalf of %s',
            $note['actor_name'],
            $note['assignee_name'] ?? 'nobody (unassigned)'
        );

        return $comments === null || $comments === ''
            ? $line
            : $line."\n".$comments;
    }
}
