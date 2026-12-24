<?php

namespace App\Models;

use App\Enums\PpmHoldReasonEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One hold on an Open PPM (docs/CONCEPT-CHANGES.md, CC-23).
 *
 * @property int $id
 * @property int $work_order_id
 * @property string $reason
 * @property string|null $remarks
 * @property \Illuminate\Support\Carbon|null $expected_until
 * @property bool $needs_approval
 * @property string|null $decision
 * @property \Illuminate\Support\Carbon|null $frozen_since
 * @property int $applied_minutes
 * @property \Illuminate\Support\Carbon|null $lapsed_at
 * @property \Illuminate\Support\Carbon|null $extension_until
 * @property int $previous_status
 * @property \Illuminate\Support\Carbon|null $ended_at
 */
class PpmHold extends Model
{
    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    protected $fillable = [
        'work_order_id',
        'reason',
        'remarks',
        'expected_until',
        'needs_approval',
        'decision',
        'decided_by',
        'decided_at',
        'decision_note',
        'frozen_since',
        'applied_minutes',
        'lapsed_at',
        'extension_until',
        'extension_requested_by',
        'extension_requested_at',
        'previous_status',
        'requested_by',
        'ended_at',
        'ended_by',
    ];

    protected $casts = [
        'expected_until' => 'datetime',
        'needs_approval' => 'boolean',
        'decided_at' => 'datetime',
        'frozen_since' => 'datetime',
        'applied_minutes' => 'integer',
        'lapsed_at' => 'datetime',
        'extension_until' => 'datetime',
        'extension_requested_at' => 'datetime',
        'previous_status' => 'integer',
        'ended_at' => 'datetime',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isOpen(): bool
    {
        return $this->ended_at === null;
    }

    public function isWaitingForDecision(): bool
    {
        return $this->isOpen() && $this->decision === null;
    }

    /** The hold stops the time now: a spare part, or another reason a supervisor approved. */
    public function isFrozen(): bool
    {
        return $this->frozen_since !== null;
    }

    /**
     * What the app and the web show: waiting (time runs, a supervisor decides), frozen (time stopped),
     * time_passed (the expected end passed, time runs again), or ended.
     *
     * @return 'waiting_for_approval'|'frozen'|'time_passed'|'ended'
     */
    public function state(): string
    {
        if (! $this->isOpen()) {
            return 'ended';
        }
        if ($this->isFrozen()) {
            return 'frozen';
        }
        if ($this->lapsed_at !== null) {
            return 'time_passed';
        }

        return 'waiting_for_approval';
    }

    /** @return array{en: string, ar: string} */
    public function reasonLabel(): array
    {
        return PpmHoldReasonEnum::label($this->reason);
    }

    /**
     * The hold as the web and the app read it (OpenPpm resources, key current_hold).
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'reason' => $this->reason,
            'reason_label' => $this->reasonLabel(),
            'remarks' => $this->remarks,
            'state' => $this->state(),
            'needs_approval' => (bool) $this->needs_approval,
            'decision' => $this->decision,
            'decision_note' => $this->decision_note,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'decided_by' => $this->decided_by,
            'requested_by' => $this->requested_by,
            'expected_until' => $this->expected_until?->toIso8601String(),
            'frozen_since' => $this->frozen_since?->toIso8601String(),
            'lapsed_at' => $this->lapsed_at?->toIso8601String(),
            'extension_until' => $this->extension_until?->toIso8601String(),
            'extension_requested_by' => $this->extension_requested_by,
            'stopped_minutes' => (int) $this->applied_minutes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
