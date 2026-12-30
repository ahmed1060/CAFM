<?php

namespace App\Models;

use App\Enums\SystemLogAction;
use App\Enums\WorkOrderTypeEnum;
use App\Events\WorkOrderChanged;
use App\Models\Scopes\HideArchivedSites;
use App\Support\LatePpmLock;
use App\Support\NumberSequence;
use App\Support\PpmDueWindow;
use App\Traits\OnlyNewAtOpenSites;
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
    use OnlyNewAtOpenSites;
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
        'ppm_due_shift_minutes',
        'ppm_due_frozen_since',
        'work_order_type',
        'site_id',
        'department_id',
        'department_category_id',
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
        'technician_unavailable_at',
        'technician_unavailable_reason',
        'unavailable_technician_id',
        'asset_id',
        // V7 / CAFM Industrial (S2): 1 scanned, 2 picked; note when picked on a scan-only site
        'machine_source',
        // Owner decision #11 (Dec 22): AssetDomainEnum, from the asset, else the site.
        'request_domain',
        'machine_note',
        'external_request_id',
        'external_source',
        'wo_number',
        'target_response_at',
        'target_resolution_at',
        'sla_response_breach_notified_at',
        'sla_resolution_breach_notified_at',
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
        'department_category_id',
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
        'technician_unavailable_at' => 'datetime',
        'ppm_due_shift_minutes' => 'integer',
        'ppm_due_frozen_since' => 'datetime',
        'target_response_at' => 'datetime',
        'target_resolution_at' => 'datetime',
        'sla_response_breach_notified_at' => 'datetime',
        'sla_resolution_breach_notified_at' => 'datetime',
        'responded_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'closed_at' => 'datetime',
        'on_hold_started_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // P1-32 (D3): a PPM work order always does its plan's department's work, whichever code
        // path creates it.
        static::creating(function (WorkOrder $workOrder): void {
            if ((int) $workOrder->work_order_type !== WorkOrderTypeEnum::PPM
                || $workOrder->department_id !== null
                || $workOrder->ppm_plan_id === null) {
                return;
            }

            $plan = PpmPlan::withTrashed()->find($workOrder->ppm_plan_id);
            if ($plan?->department_id !== null) {
                $workOrder->department_id = $plan->department_id;
                $workOrder->department_category_id ??= $plan->department_category_id;
            }
        });

        // P1-35 (FRM-19): a moved deadline is a new deadline, so it can be alerted on again.
        static::updating(function (WorkOrder $workOrder): void {
            if ($workOrder->isDirty('target_response_at') && ! $workOrder->isDirty('sla_response_breach_notified_at')) {
                $workOrder->sla_response_breach_notified_at = null;
            }
            if ($workOrder->isDirty('target_resolution_at') && ! $workOrder->isDirty('sla_resolution_breach_notified_at')) {
                $workOrder->sla_resolution_breach_notified_at = null;
            }
        });

        // CC-28: a new technician, whichever path gives one, answers "needs re-assign".
        static::updating(function (WorkOrder $workOrder): void {
            if ($workOrder->isDirty('assigned_to') && $workOrder->assigned_to !== null) {
                $workOrder->technician_unavailable_at = null;
                $workOrder->technician_unavailable_reason = null;
                $workOrder->unavailable_technician_id = null;
            }
        });

        // P1-34 (INT-23): spare parts follow the work order's asset when the asset is corrected.
        static::updated(function (WorkOrder $workOrder): void {
            if ($workOrder->wasChanged('asset_id')) {
                WorkOrderSparePart::query()
                    ->where('work_order_id', $workOrder->id)
                    ->update(['asset_id' => $workOrder->asset_id]);
            }
        });

        // PERF-FE-06: tell the users who can see the work order, so open pages refresh. A restore
        // saves the model, so it is announced as an update.
        static::created(fn (WorkOrder $workOrder) => WorkOrderChanged::broadcastSafely($workOrder, WorkOrderChanged::CREATED));
        static::updated(function (WorkOrder $workOrder): void {
            $changed = array_diff(array_keys($workOrder->getChanges()), self::CHANGES_NOT_ANNOUNCED);
            if ($changed !== []) {
                WorkOrderChanged::broadcastSafely($workOrder, WorkOrderChanged::UPDATED);
            }
        });
        static::deleted(fn (WorkOrder $workOrder) => WorkOrderChanged::broadcastSafely($workOrder, WorkOrderChanged::DELETED));
    }

    /**
     * PERF-FE-06: bookkeeping columns whose change alone does not change what anyone sees.
     *
     * @var list<string>
     */
    private const CHANGES_NOT_ANNOUNCED = [
        'updated_at',
        'sla_response_breach_notified_at',
        'sla_resolution_breach_notified_at',
    ];

    public function site(): BelongsTo
    {
        // P1-27: history keeps pointing at its site after the site is archived.
        return $this->belongsTo(Site::class)->withoutGlobalScope(HideArchivedSites::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * P1-31 (D1): the department's category (replaces maintenance_category).
     */
    public function departmentCategory(): BelongsTo
    {
        return $this->belongsTo(DepartmentCategory::class);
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

    /** CC-28: who had the work before the system took them off it, also when deleted since. */
    public function unavailableTechnician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unavailable_technician_id')->withTrashed();
    }

    /** CC-28: the technician was taken off by the system and nobody has the work yet. */
    public function needsReassign(): bool
    {
        return $this->technician_unavailable_at !== null
            && $this->assigned_to === null
            && $this->completed_at === null
            && (int) $this->status !== \App\Enums\WorkOrderStatusEnum::CLOSED;
    }

    /**
     * What the screens show about it. The name only where one order is shown.
     *
     * @return array{reason: string|null, since: string|null, technician_name?: string|null}|null
     */
    public function technicianUnavailableSummary(bool $withName = false): ?array
    {
        if (! $this->needsReassign()) {
            return null;
        }

        return [
            'reason' => $this->technician_unavailable_reason,
            'since' => $this->technician_unavailable_at?->toDateTimeString(),
        ] + ($withName ? ['technician_name' => $this->unavailableTechnician?->full_name] : []);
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
     * P1-32 (CLS-04): only work orders in the departments the user may see
     * ({@see \App\Support\WorkOrderVisibility}). Defaults to the signed-in user;
     * with no user (console, queue) nothing is filtered.
     */
    public function scopeDepartmentVisibleTo($query, ?User $user = null)
    {
        return \App\Support\WorkOrderVisibility::scopeDepartment($query, $user ?? auth()->user());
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
     * Scope: PPMs whose last day has passed. The same rule as {@see self::isPpmScheduleOverdue()}.
     * The caller decides whether completed orders count.
     */
    public function scopePastPpmDeadline($query)
    {
        // CC-23: hold time moves the deadline (ppm_due_shift_minutes), and while a hold stops the
        // PPM's time the deadline is compared with the moment it stopped, not with now.
        $now = now()->toDateTimeString();
        $at = 'COALESCE(work_orders.ppm_due_frozen_since, ?)';

        return $query->where(function ($q) use ($now, $at) {
            $q->where(function ($inner) use ($now, $at) {
                $inner->whereNotNull('assignment_expires_at')
                    ->whereRaw("DATE_ADD(work_orders.assignment_expires_at, INTERVAL work_orders.ppm_due_shift_minutes MINUTE) < {$at}", [$now]);
            })->orWhere(function ($inner) use ($now, $at) {
                // The whole due day, then 12:01 AM (PpmDueWindow::deadline with no plan days).
                $inner->whereNull('assignment_expires_at')
                    ->whereNotNull('ppm_due_date')
                    ->whereRaw("DATE_ADD(work_orders.ppm_due_date, INTERVAL (1441 + work_orders.ppm_due_shift_minutes) MINUTE) < {$at}", [$now]);
            });
        });
    }

    /**
     * Generate next WO number: WO-{year}-{sequence}, e.g. WO-2026-001.
     *
     * P1-26 (PERF-04): the sequence comes from a per-year counter row taken under a lock,
     * so two orders created at the same moment never get the same number. The counter
     * starts from the highest number in use (soft-deleted rows included, since the unique
     * index still covers them). Pass $catchUp after a clash so it skips past numbers that
     * were set by hand or imported.
     */
    public static function generateNextWoNumber(bool $catchUp = false): string
    {
        $year = now()->format('Y');
        $prefix = "WO-{$year}-";

        $sequence = NumberSequence::next(
            "work_orders:{$year}",
            fn (): int => (int) static::withTrashed()
                ->where('wo_number', 'like', $prefix . '%')
                ->selectRaw('MAX(CAST(SUBSTRING_INDEX(wo_number, "-", -1) AS UNSIGNED)) as max_seq')
                ->value('max_seq'),
            $catchUp
        );

        return $prefix . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    public static function isDuplicateWoNumberQueryException(\Illuminate\Database\QueryException $exception): bool
    {
        if ($exception->getCode() !== '23000') {
            return false;
        }

        // P1-26 (BE-05): only the wo_number index counts. A clash on the PPM cycle index
        // (uq_work_orders_ppm_asset_cycle) is a real duplicate, not a number to retry.
        return str_contains($exception->getMessage(), 'work_orders_wo_number_unique');
    }

    /** CC-23: every hold of this PPM, newest first. */
    public function ppmHolds(): HasMany
    {
        return $this->hasMany(PpmHold::class)->latest('id');
    }

    /** CC-23: the hold that is still open, if any. */
    public function openPpmHold(): HasOne
    {
        return $this->hasOne(PpmHold::class)->whereNull('ended_at')->latestOfMany();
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
        // P1-28 (DB-07): the task list is fixed when the order is made. Tasks later removed from
        // their checklist stay on it, and the copied name/description/required/order/group are shown.
        return $this->belongsToMany(MaintenanceTask::class, 'work_order_maintenance_tasks')
            ->using(WorkOrderMaintenanceTask::class)
            ->withPivot(array_merge(['id', 'completed', 'completed_at', 'completed_by', 'notes'], WorkOrderMaintenanceTask::SNAPSHOT_COLUMNS))
            ->withTimestamps()
            ->withTrashed();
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

        return $this->systemLogs()->with('actor.roles')->get();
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
        // P1-39 (PERF-07b): find the notifications through their indexed reference columns,
        // then read their logs through the indexed subject columns. No JSON-path scan.
        $notificationIds = Notification::withTrashed()
            ->where('reference_type', self::class)
            ->where('reference_id', (int) $this->id)
            ->pluck('id');

        if ($notificationIds->isEmpty()) {
            return new \Illuminate\Database\Eloquent\Collection();
        }

        return SystemLog::query()
            ->where('subject_type', Notification::class)
            ->whereIn('subject_id', $notificationIds)
            ->where('action', SystemLogAction::NOTIFICATION_CREATED)
            ->with('actor.roles')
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
            'department_id' => $this->department_id,
            'department_category_id' => $this->department_category_id,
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
     * The plan's days when it has them (assignment_expires_at); otherwise the end of ppm_due_date.
     */
    public function ppmEffectiveDueAt(): ?Carbon
    {
        if ((int) $this->work_order_type !== WorkOrderTypeEnum::PPM || $this->ppm_plan_id === null) {
            return null;
        }

        // CC-23: approved hold time moves the PPM's deadline.
        $shift = (int) ($this->ppm_due_shift_minutes ?? 0);

        if ($this->assignment_expires_at !== null) {
            return $this->assignment_expires_at->copy()->addMinutes($shift);
        }

        if ($this->ppm_due_date !== null) {
            return PpmDueWindow::deadline($this->ppm_due_date, null)->addMinutes($shift);
        }

        return $this->target_resolution_at?->copy();
    }

    /**
     * The moment the PPM's lateness is measured at: now, or, while a hold stops its time
     * (CC-23), the moment the hold stopped it.
     */
    public function ppmClockAt(): Carbon
    {
        return $this->ppm_due_frozen_since?->copy() ?? now();
    }

    /**
     * True when a technician can no longer be assigned: the plan's days have passed and the
     * company locks late PPMs (Settings, off by default). Without the lock a late PPM is only overdue.
     */
    public function isPpmAssignmentExpired(): bool
    {
        if ((int) $this->work_order_type !== WorkOrderTypeEnum::PPM || $this->ppm_plan_id === null) {
            return false;
        }

        if ($this->completed_at !== null || (int) $this->status === \App\Enums\WorkOrderStatusEnum::CLOSED) {
            return false;
        }

        if ($this->assignment_expires_at === null || ! $this->ppmClockAt()->gt($this->ppmEffectiveDueAt())) {
            return false;
        }

        return app(LatePpmLock::class)->appliesToSite($this->site_id !== null ? (int) $this->site_id : null);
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

        // If not completed, overdue means now (or the moment a hold stopped the time) is after effective due.
        return $this->ppmClockAt()->gt($effectiveDue);
    }

    /**
     * Open PPM schedule status used by the dashboard/mobile UI.
     *
     * - completed: completed_at is set (is_overdue indicates late completion)
     * - expired: overdue and locked, because the company locks late PPMs
     * - overdue: not completed, and the last day allowed has passed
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

        $totalMinutes = (int) $start->diffInMinutes($end, true);

        $storedFrozen = (int) ($this->sla_frozen_minutes ?? 0);
        $currentHoldFrozen = 0;
        if ($this->on_hold_started_at) {
            $currentHoldFrozen = (int) $this->on_hold_started_at->diffInMinutes($end, true);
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
            $responseExpected = max(0, (int) $createdAt->diffInMinutes($this->target_response_at, true) - $frozen);
        }
        $responseActual = null;
        if ($createdAt && $this->responded_at) {
            $responseActual = (int) $createdAt->diffInMinutes($this->responded_at, true);
        }
        $responseVariance = ($responseExpected !== null && $responseActual !== null) ? ($responseActual - $responseExpected) : null;

        $resolutionExpected = null;
        if ($createdAt && $this->target_resolution_at) {
            $resolutionExpected = max(0, (int) $createdAt->diffInMinutes($this->target_resolution_at, true) - $frozen);
        }
        $resolutionActual = null;
        $resolutionEnd = $this->completed_at ?? $this->closed_at ?? null;
        if ($createdAt && $resolutionEnd) {
            $resolutionActual = (int) $createdAt->diffInMinutes($resolutionEnd, true);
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
