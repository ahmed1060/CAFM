<?php

namespace App\Models;

use App\Enums\SystemLogAction;
use App\Enums\WorkOrderTypeEnum;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class WorkOrder extends Model
{
    use HasFactory;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'ppm_plan_id',
        'ppm_due_date',
        'assignment_expires_at',
        'work_order_type',
        'site_id',
        'department_id',
        'building_id',
        'floor_id',
        'unit_id',
        'sub_location',
        'service_type',
        'maintenance_category',
        'priority',
        'description',
        'status',
        'created_by',
        'reported_by',
        'assigned_to',
        'asset_id',
        // V7 / CAFM Industrial (S2): 1 scanned, 2 picked; note when picked on a scan-only site
        'machine_source',
        'machine_note',
        'external_request_id',
        'external_source',
        'wo_number',
        'target_response_at',
        'target_resolution_at',
        'responded_at',
        'started_at',
        'completed_at',
        'closed_at',
        'on_hold_reason',
        'on_hold_started_at',
        'sla_frozen_minutes',
        'location',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'ppm_plan_id',
        'work_order_type',
        'site_id',
        'department_id',
        'building_id',
        'floor_id',
        'unit_id',
        'service_type',
        'maintenance_category',
        'priority',
        'status',
        'assigned_to',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'description',
        'wo_number',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'service_type' => 'integer',
        'work_order_type' => 'integer',
        'maintenance_category' => 'integer',
        'priority' => 'integer',
        'status' => 'integer',
        'ppm_due_date' => 'date',
        'assignment_expires_at' => 'datetime',
        'target_response_at' => 'datetime',
        'target_resolution_at' => 'datetime',
        'responded_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'closed_at' => 'datetime',
        'on_hold_started_at' => 'datetime',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Canonical location path key: unit-building-site (e.g. 25-Building 312-Gardenia).
     */
    public function locationKey(?string $locale = 'en'): ?string
    {
        $unitLabel = null;
        if ($this->relationLoaded('unit') && $this->unit) {
            $unitLabel = $this->unit->unit_code
                ?: $this->unit->getTranslation('name', $locale, false)
                ?: $this->unit->getTranslation('name', 'ar', false)
                ?: $this->unit->getTranslation('name', 'en', false);
        }

        $buildingLabel = null;
        if ($this->relationLoaded('building') && $this->building) {
            $buildingLabel = $this->building->getTranslation('name', $locale, false)
                ?: $this->building->getTranslation('name', 'ar', false)
                ?: $this->building->getTranslation('name', 'en', false);
        }

        $siteLabel = null;
        if ($this->relationLoaded('site') && $this->site) {
            $siteLabel = $this->site->getTranslation('name', $locale, false)
                ?: $this->site->getTranslation('name', 'ar', false)
                ?: $this->site->getTranslation('name', 'en', false);
        }

        $parts = array_values(array_filter(
            [$unitLabel, $buildingLabel, $siteLabel],
            static fn ($part) => $part !== null && trim((string) $part) !== ''
        ));

        return $parts === [] ? null : implode('-', $parts);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function ppmPlan(): BelongsTo
    {
        return $this->belongsTo(PpmPlan::class, 'ppm_plan_id');
    }

    /**
     * Scope: Open PPM work orders (work_order_type = PPM, ppm_plan_id set, not completed, status open).
     */
    public function scopeOpenPpmWorkOrders($query)
    {
        return $query->where('work_order_type', \App\Enums\WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id')
            ->whereNull('completed_at')
            ->whereIn('status', [
                \App\Enums\WorkOrderStatusEnum::SUBMITTED,
                \App\Enums\WorkOrderStatusEnum::ASSIGNED,
                \App\Enums\WorkOrderStatusEnum::RESPONDING,
                \App\Enums\WorkOrderStatusEnum::IN_PROGRESS,
            ]);
    }

    /**
     * Scope: Overdue PPM work orders (open PPM WOs with target_resolution_at in the past).
     */
    public function scopeOverduePpmWorkOrders($query)
    {
        return $query->openPpmWorkOrders()
            ->where('target_resolution_at', '<', now());
    }

    /**
     * Generate next WO number: WO-{year}-{sequence}, e.g. WO-2026-001.
     * Includes soft-deleted rows so numbers are never reused while the unique index still applies.
     */
    public static function generateNextWoNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "WO-{$year}-";

        // Avoid loading every WO number into memory (OOM during bulk PPM generation).
        $maxSequence = (int) static::withTrashed()
            ->where('wo_number', 'like', $prefix . '%')
            ->selectRaw('MAX(CAST(SUBSTRING_INDEX(wo_number, "-", -1) AS UNSIGNED)) as max_seq')
            ->value('max_seq');

        return $prefix . str_pad((string) ($maxSequence + 1), 3, '0', STR_PAD_LEFT);
    }

    public static function isDuplicateWoNumberQueryException(\Illuminate\Database\QueryException $exception): bool
    {
        if ($exception->getCode() !== '23000') {
            return false;
        }

        return str_contains($exception->getMessage(), 'wo_number')
            || str_contains($exception->getMessage(), 'work_orders_wo_number_unique')
            || str_contains($exception->getMessage(), 'Duplicate entry');
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(WorkOrderAssignment::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(WorkOrderStatusHistory::class)->orderBy('created_at');
    }

    public function media(): HasMany
    {
        return $this->hasMany(WorkOrderMedia::class);
    }

    /**
     * Maintenance tasks for this work order (PPM checklists).
     */
    public function maintenanceTasks(): BelongsToMany
    {
        return $this->belongsToMany(MaintenanceTask::class, 'work_order_maintenance_tasks')
            ->withPivot('completed', 'completed_at', 'completed_by', 'notes')
            ->withTimestamps();
    }

    /**
     * V7 S3: every spare part on this work order (work_order_parts), any status.
     */
    public function parts(): HasMany
    {
        return $this->hasMany(WorkOrderPart::class);
    }

    /**
     * Parts that were requested (any status since). V7 S3: read from work_order_parts.
     */
    public function sparePartsRequests(): HasMany
    {
        return $this->hasMany(WorkOrderPart::class)->whereNotNull('requested_at');
    }

    /**
     * Parts on this work order that count: requested, approved, issued or used (not rejected or
     * cancelled). V7 S3: read from work_order_parts.
     */
    public function workOrderSpareParts(): HasMany
    {
        return $this->hasMany(WorkOrderPart::class)->whereIn('status', \App\Enums\WorkOrderPartStatusEnum::live());
    }

    /**
     * Audit log rows where this work order is the subject (newest first).
     */
    public function systemLogs(): MorphMany
    {
        return $this->morphMany(SystemLog::class, 'subject', 'subject_type', 'subject_id')
            ->orderByDesc('id');
    }

    /**
     * All system logs for API payloads. Uses eager-loaded relation when present; otherwise one query.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, SystemLog>
     */
    public function logsForApiResponse()
    {
        if ($this->relationLoaded('systemLogs')) {
            return $this->systemLogs;
        }

        return $this->systemLogs()->with('actor')->get();
    }

    /**
     * Notification audit rows that reference this work order (newest first).
     *
     * These are stored as SystemLog rows with:
     * - action = notification_created
     * - subject_type = Notification::class
     * - new_values.reference.type = WorkOrder::class
     * - new_values.reference.id = this work order id
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, SystemLog>
     */
    public function notificationLogsForApiResponse()
    {
        return SystemLog::query()
            ->where('action', SystemLogAction::NOTIFICATION_CREATED)
            ->where('subject_type', Notification::class)
            ->where('new_values->reference->type', self::class)
            ->where('new_values->reference->id', (int) $this->id)
            ->with('actor')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Full audit trail logs for this work order (system logs + related notification logs).
     *
     * @return \Illuminate\Support\Collection<int, SystemLog>
     */
    public function auditTrailLogsForApiResponse()
    {
        $base = $this->logsForApiResponse();
        $notif = $this->notificationLogsForApiResponse();

        return $base
            ->concat($notif)
            ->sortByDesc(function (SystemLog $l) {
                return [$l->created_at?->timestamp ?? 0, (int) $l->id];
            })
            ->values();
    }

    /**
     * Whitelisted attributes for system_logs.old_values / new_values (no relations).
     *
     * @return array<string, mixed>
     */
    public function systemLogSnapshot(): array
    {
        return [
            'id' => $this->id,
            'wo_number' => $this->wo_number,
            'work_order_type' => $this->work_order_type,
            'site_id' => $this->site_id,
            'building_id' => $this->building_id,
            'floor_id' => $this->floor_id,
            'unit_id' => $this->unit_id,
            'asset_id' => $this->asset_id,
            'ppm_plan_id' => $this->ppm_plan_id,
            'status' => $this->status,
            'priority' => $this->priority,
            'service_type' => $this->service_type,
            'maintenance_category' => $this->maintenance_category,
            'assigned_to' => $this->assigned_to,
            'created_by' => $this->created_by,
            'reported_by' => $this->reported_by,
            'description' => $this->description,
            'on_hold_reason' => $this->on_hold_reason,
            'target_response_at' => $this->target_response_at?->toIso8601String(),
            'target_resolution_at' => $this->target_resolution_at?->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'on_hold_started_at' => $this->on_hold_started_at?->toIso8601String(),
            'sla_frozen_minutes' => $this->sla_frozen_minutes,
        ];
    }

    /**
     * Timestamp of the latest status history entry for the given status.
     * Used to track events like "completed" and "reassigned" even if the main columns are later cleared.
     */
    public function latestStatusAt(int $status): ?Carbon
    {
        if ($this->relationLoaded('statusHistory')) {
            $row = $this->statusHistory
                ->where('status', $status)
                ->sortByDesc(fn ($h) => $h->created_at)
                ->first();

            return $row?->created_at;
        }

        return WorkOrderStatusHistory::query()
            ->where('work_order_id', $this->id)
            ->where('status', $status)
            ->orderByDesc('created_at')
            ->value('created_at');
    }

    public function lastCompletedAt(): ?Carbon
    {
        return $this->latestStatusAt(\App\Enums\WorkOrderStatusEnum::PENDING_REVIEW);
    }

    public function lastReassignedAt(): ?Carbon
    {
        return $this->latestStatusAt(\App\Enums\WorkOrderStatusEnum::REASSIGNED);
    }

    /**
     * Effective Open PPM due-by datetime used for overdue/expired schedule checks.
     * Prefer assignment window end when set; otherwise fall back to ppm_due_date.
     */
    public function ppmEffectiveDueAt(): ?Carbon
    {
        if ((int) $this->work_order_type !== WorkOrderTypeEnum::PPM || $this->ppm_plan_id === null) {
            return null;
        }

        if ($this->assignment_expires_at !== null) {
            return $this->assignment_expires_at->copy();
        }

        if ($this->ppm_due_date !== null) {
            return $this->ppm_due_date->copy()->startOfDay()->addMinute();
        }

        return $this->target_resolution_at?->copy();
    }

    /**
     * True when the Open PPM assign window has ended (assignment_expires_at in the past).
     */
    public function isPpmAssignmentExpired(): bool
    {
        if ((int) $this->work_order_type !== WorkOrderTypeEnum::PPM || $this->ppm_plan_id === null) {
            return false;
        }

        if ($this->completed_at !== null || (int) $this->status === \App\Enums\WorkOrderStatusEnum::CLOSED) {
            return false;
        }

        if ($this->assignment_expires_at === null) {
            return false;
        }

        return now()->gt($this->assignment_expires_at);
    }

    /**
     * Whether a technician may still be assigned to this Open PPM.
     */
    public function canAssignPpmTechnician(): bool
    {
        if ((int) $this->work_order_type !== WorkOrderTypeEnum::PPM || $this->ppm_plan_id === null) {
            return false;
        }

        if ($this->completed_at !== null || (int) $this->status === \App\Enums\WorkOrderStatusEnum::CLOSED) {
            return false;
        }

        return ! $this->isPpmAssignmentExpired();
    }

    /**
     * PPM schedule only: overdue when the work order is still open (not completed) and
     * the effective due-by is in the past. Matches overdue filters that use target_resolution_at
     * when that field mirrors the assign window.
     *
     * Open PPM screens use this flag — not SLA response/resolution analytics.
     */
    public function isPpmScheduleOverdue(): bool
    {
        if ((int) $this->work_order_type !== WorkOrderTypeEnum::PPM || $this->ppm_plan_id === null) {
            return false;
        }

        $effectiveDue = $this->ppmEffectiveDueAt();
        if ($effectiveDue === null) {
            return false;
        }

        // If completed, overdue means completed after effective due.
        if ($this->completed_at !== null) {
            return $this->completed_at->gt($effectiveDue);
        }

        // If not completed, overdue means now is after effective due.
        return now()->gt($effectiveDue);
    }

    /**
     * Open PPM schedule status used by the dashboard/mobile UI.
     *
     * - completed: completed_at is set (is_overdue indicates late completion)
     * - expired: not completed and assign window (assignment_expires_at) has passed
     * - overdue: not completed, no assign window, and now is after ppm_due_date
     * - open: not completed and not overdue/expired
     *
     * @return 'open'|'overdue'|'expired'|'completed'
     */
    public function ppmScheduleStatus(): string
    {
        if ((int) $this->work_order_type !== WorkOrderTypeEnum::PPM || $this->ppm_plan_id === null) {
            return 'open';
        }

        if ($this->completed_at !== null) {
            return 'completed';
        }

        if ($this->isPpmAssignmentExpired()) {
            return 'expired';
        }

        return $this->isPpmScheduleOverdue() ? 'overdue' : 'open';
    }

    /**
     * Time tracking payload used by dashboards (mainly corrective; not used for Open PPM overdue UI).
     *
     * - total_minutes: created_at -> completed_at (or closed_at; otherwise now)
     * - frozen_minutes: sla_frozen_minutes + (if currently on hold) on_hold_started_at -> end
     * - active_sla_minutes: total - frozen
     *
     * For Open PPM list/detail, prefer {@see self::isPpmScheduleOverdue()} instead of SLA-style fields.
     *
     * @return array{total_minutes: ?int, active_sla_minutes: ?int, frozen_minutes: int}
     */
    public function timeTracking(): array
    {
        $start = $this->created_at;
        $end = $this->completed_at ?? $this->closed_at ?? now();

        if (! $start) {
            return [
                'total_minutes' => null,
                'active_sla_minutes' => null,
                'frozen_minutes' => (int) ($this->sla_frozen_minutes ?? 0),
            ];
        }

        $totalMinutes = (int) $start->diffInMinutes($end);

        $storedFrozen = (int) ($this->sla_frozen_minutes ?? 0);
        $currentHoldFrozen = 0;
        if ($this->on_hold_started_at) {
            $currentHoldFrozen = (int) $this->on_hold_started_at->diffInMinutes($end);
        }

        $frozen = max(0, $storedFrozen + $currentHoldFrozen);

        return [
            'total_minutes' => $totalMinutes,
            'active_sla_minutes' => max(0, $totalMinutes - $frozen),
            'frozen_minutes' => $frozen,
        ];
    }

    /**
     * SLA performance payload used by corrective dashboards (not exposed on Open PPM resources).
     *
     * expected_minutes is computed from stored target timestamps minus frozen_minutes.
     *
     * @return array{
     *   response_time: array{expected_minutes:?int, actual_minutes:?int, variance_minutes:?int, met:?bool},
     *   resolution_time: array{expected_minutes:?int, actual_minutes:?int, variance_minutes:?int, met:?bool}
     * }
     */
    public function slaPerformance(): array
    {
        $createdAt = $this->created_at;
        $frozen = (int) (($this->timeTracking()['frozen_minutes'] ?? null) ?? ($this->sla_frozen_minutes ?? 0));

        $responseExpected = null;
        if ($createdAt && $this->target_response_at) {
            $responseExpected = max(0, (int) $createdAt->diffInMinutes($this->target_response_at) - $frozen);
        }
        $responseActual = null;
        if ($createdAt && $this->responded_at) {
            $responseActual = (int) $createdAt->diffInMinutes($this->responded_at);
        }
        $responseVariance = ($responseExpected !== null && $responseActual !== null) ? ($responseActual - $responseExpected) : null;

        $resolutionExpected = null;
        if ($createdAt && $this->target_resolution_at) {
            $resolutionExpected = max(0, (int) $createdAt->diffInMinutes($this->target_resolution_at) - $frozen);
        }
        $resolutionActual = null;
        $resolutionEnd = $this->completed_at ?? $this->closed_at ?? null;
        if ($createdAt && $resolutionEnd) {
            $resolutionActual = (int) $createdAt->diffInMinutes($resolutionEnd);
        }
        $resolutionVariance = ($resolutionExpected !== null && $resolutionActual !== null) ? ($resolutionActual - $resolutionExpected) : null;

        return [
            'response_time' => [
                'expected_minutes' => $responseExpected,
                'actual_minutes' => $responseActual,
                'variance_minutes' => $responseVariance,
                'met' => $responseVariance !== null ? ($responseVariance <= 0) : null,
            ],
            'resolution_time' => [
                'expected_minutes' => $resolutionExpected,
                'actual_minutes' => $resolutionActual,
                'variance_minutes' => $resolutionVariance,
                'met' => $resolutionVariance !== null ? ($resolutionVariance <= 0) : null,
            ],
        ];
    }
}
