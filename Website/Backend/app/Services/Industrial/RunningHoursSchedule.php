<?php

namespace App\Services\Industrial;

use App\Enums\FrequencyEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\MeterReadingSourceEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\AssetMeterReading;
use App\Models\AssetPpmSchedule;
use App\Models\Building;
use App\Models\Floor;
use App\Models\PpmPlan;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\SystemLogService;
use App\Support\AssetCategoryHierarchy;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * V7 / CAFM Industrial, S4 (docs/v7/S4-running-hours-ppm.md, decisions Q1-Q5): PPM by running
 * hours, by calendar, or whichever comes first, counted per machine from when the PPM was last done
 * on it. Lives beside ppm:generate-work-orders and never touches it: a machine-schedule plan has no
 * next_due, so the classic generator skips it (docs/v2/BRANCHING.md).
 *
 * A work order is numbered as Phase 1's classic generator does (P1-26): the locked per-year
 * counter, and a fresh number when the insert clashes on wo_number (see createIfDue). It takes the
 * plan's department and is created by the System account (P1-32, merge decision #15).
 */
class RunningHoursSchedule
{
    private const STAFF = [UserRoleEnum::SUPER_ADMIN, UserRoleEnum::ADMIN, UserRoleEnum::SITE_MANAGER, UserRoleEnum::SUPERVISOR];

    public function __construct(private SystemLogService $systemLog)
    {
    }

    public static function isMachineSchedule(PpmPlan $plan): bool
    {
        return $plan->hours_interval !== null || $plan->calendar_every !== null;
    }

    /**
     * Merge decision #12 (owner, Dec 22): a plan counted per machine (running hours or a calendar
     * limit) may hold Industrial assets only. Facility assets keep classic plans.
     *
     * @param  array<int, int|string>  $assetIds  the assets the plan will hold
     * @return string|null  the problem, or null when the plan is fine
     */
    public static function facilityAssetProblem(bool $machineSchedule, array $assetIds): ?string
    {
        if (! $machineSchedule || $assetIds === []) {
            return null;
        }

        $facility = Asset::query()
            ->whereIn('id', array_map('intval', $assetIds))
            ->where('asset_domain', '!=', \App\Enums\AssetDomainEnum::INDUSTRIAL)
            ->orderBy('serial_number')
            ->pluck('serial_number')
            ->all();

        return $facility === []
            ? null
            : 'A running-hours or calendar-limit schedule is for Industrial assets only; these assets are Facility: '.implode(', ', $facility).'.';
    }

    /** @throws \Illuminate\Validation\ValidationException */
    public static function assertIndustrialOnly(bool $machineSchedule, array $assetIds): void
    {
        $problem = self::facilityAssetProblem($machineSchedule, $assetIds);
        if ($problem !== null) {
            throw \Illuminate\Validation\ValidationException::withMessages(['hours_interval' => $problem]);
        }
    }

    /**
     * Owner decision (Dec 22, "لازم التشيك ليست يبقى اجباري"): a plan counted per machine needs a
     * checklist, so every work order it makes gives the technician steps. Classic plans keep
     * Phase 1's rules.
     *
     * @param  array<int, int|string>  $checklistIds  the checklists the plan will hold
     */
    public static function checklistProblem(bool $machineSchedule, array $checklistIds): ?string
    {
        return $machineSchedule && array_filter($checklistIds) === []
            ? 'A running-hours or calendar-limit schedule needs a checklist, so its work orders have steps for the technician.'
            : null;
    }

    /** @throws \Illuminate\Validation\ValidationException */
    public static function assertHasChecklist(bool $machineSchedule, array $checklistIds): void
    {
        $problem = self::checklistProblem($machineSchedule, $checklistIds);
        if ($problem !== null) {
            throw ValidationException::withMessages(['checklist_ids' => $problem]);
        }
    }

    /** Running hours / Calendar / Whichever first, or null for a classic plan. */
    public static function triggerLabel(PpmPlan $plan): ?string
    {
        if ($plan->hours_interval !== null && $plan->calendar_every !== null) {
            return 'Whichever first';
        }
        if ($plan->hours_interval !== null) {
            return 'Running hours';
        }

        return $plan->calendar_every !== null ? 'Calendar' : null;
    }

    /** The asset whose counter this asset uses: a machine itself, a unit or component its machine. */
    public function machineOf(Asset $asset): Asset
    {
        $cursor = $asset;
        for ($depth = 0; $depth < 5; $depth++) {
            if ((int) $cursor->industrial_level === IndustrialLevelEnum::MACHINE || ! $cursor->parent_id) {
                return $cursor;
            }
            $parent = Asset::query()->find($cursor->parent_id);
            if (! $parent) {
                return $cursor;
            }
            $cursor = $parent;
        }

        return $cursor;
    }

    public function latest(Asset $machine): ?AssetMeterReading
    {
        return AssetMeterReading::query()
            ->where('asset_id', $machine->id)
            ->orderByDesc('read_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Record a reading of the asset's machine counter, then create any PPM that is now due.
     *
     * @param  array{read_at?: mixed, note?: ?string, work_order_id?: ?int, meter_replaced?: bool, source?: int}  $options
     */
    public function record(Asset $asset, float $reading, ?User $user, array $options = []): AssetMeterReading
    {
        $machine = $this->machineOf($asset);
        $readAt = isset($options['read_at']) && $options['read_at'] ? Carbon::parse($options['read_at']) : now();
        $replaced = (bool) ($options['meter_replaced'] ?? false);
        $workOrderId = $options['work_order_id'] ?? null;

        if ($replaced && $user && ! $user->hasAnyRole(self::STAFF)) {
            abort(403, 'Only staff can record a replaced counter.');
        }

        $row = DB::transaction(function () use ($machine, $reading, $readAt, $replaced, $workOrderId, $user, $options) {
            Asset::query()->whereKey($machine->id)->lockForUpdate()->first();
            $last = $this->latest($machine);

            if ($last && $readAt->lt($last->read_at)) {
                throw ValidationException::withMessages([
                    'read_at' => 'The last reading of this machine is later ('.$last->read_at->toDateTimeString().').',
                ]);
            }

            if ($replaced) {
                // The new counter starts again: keep the hours still to run on every plan.
                $delta = $reading - ($last?->reading ?? 0.0);
                foreach ($this->schedulesForMachine($machine) as $schedule) {
                    $schedule->last_done_hours = $schedule->last_done_hours !== null ? $schedule->last_done_hours + $delta : null;
                    $schedule->due_hours = $schedule->due_hours !== null ? $schedule->due_hours + $delta : null;
                    $schedule->save();
                }
            } elseif ($last && $reading < $last->reading) {
                throw ValidationException::withMessages([
                    'reading' => sprintf(
                        'The counter can\'t go down: the last reading was %s h on %s. If the counter was replaced, record it as replaced.',
                        rtrim(rtrim(number_format($last->reading, 1, '.', ''), '0'), '.'),
                        $last->read_at->toDateString()
                    ),
                ]);
            }

            return AssetMeterReading::query()->create([
                'asset_id' => $machine->id,
                'reading' => $reading,
                'read_at' => $readAt,
                'source' => $replaced ? MeterReadingSourceEnum::METER_REPLACED
                    : ($workOrderId ? MeterReadingSourceEnum::PPM_FINISH : ($options['source'] ?? MeterReadingSourceEnum::ENTERED)),
                'work_order_id' => $workOrderId,
                'recorded_by' => $user?->id,
                'note' => $this->clean($options['note'] ?? null),
            ]);
        });

        $this->checkMachine($machine);

        return $row;
    }

    /**
     * Every row of an active machine-schedule plan whose asset uses this machine's counter.
     *
     * @return Collection<int, AssetPpmSchedule>
     */
    public function schedulesForMachine(Asset $machine, bool $activeOnly = false): Collection
    {
        $ids = [$machine->id];
        $level = [$machine->id];
        for ($depth = 0; $depth < 3 && $level !== []; $depth++) {
            $level = Asset::query()->whereIn('parent_id', $level)->pluck('id')->all();
            $ids = array_merge($ids, $level);
        }

        return AssetPpmSchedule::query()
            ->whereIn('asset_id', $ids)
            ->whereHas('plan', fn (Builder $q) => $this->machinePlans($q, $activeOnly))
            ->with(['plan', 'asset'])
            ->orderBy('id')
            ->get();
    }

    /**
     * Start the count of a row that has none yet (Q5): the date from the plan's start date or today,
     * the hours from the machine's latest reading. Then work out its due hours and date.
     */
    public function ensureStarted(AssetPpmSchedule $schedule, ?Carbon $today = null): AssetPpmSchedule
    {
        $plan = $schedule->plan;
        $today ??= Carbon::today();

        $startedFrom = null;
        if ($plan->hours_interval !== null && $schedule->last_done_hours === null) {
            $startedFrom = $this->latest($this->machineOf($schedule->asset));
            if ($startedFrom) {
                $schedule->last_done_hours = $startedFrom->reading;
            }
        }
        if ($schedule->last_done_at === null) {
            // Q5: the plan's start date; otherwise the day of the reading the count starts from; otherwise today.
            $schedule->last_done_at = $plan->start_date
                ? Carbon::parse($plan->start_date)
                : ($startedFrom ? $startedFrom->read_at->copy()->startOfDay() : $today);
        }

        $this->computeDue($schedule);
        if ($schedule->isDirty()) {
            $schedule->save();
        }

        return $schedule;
    }

    public function computeDue(AssetPpmSchedule $schedule): void
    {
        $plan = $schedule->plan;
        $schedule->due_hours = $plan->hours_interval !== null && $schedule->last_done_hours !== null
            ? $schedule->last_done_hours + (int) $plan->hours_interval
            : null;
        $schedule->due_date = $plan->calendar_every !== null && $schedule->last_done_at !== null
            ? $this->addCalendar(Carbon::parse($schedule->last_done_at), (int) $plan->calendar_every, (int) $plan->frequency)
            : null;
    }

    /** Every N × the plan's frequency (6 × Monthly = 6 months). */
    public function addCalendar(Carbon $from, int $every, int $frequency): Carbon
    {
        $from = $from->copy()->startOfDay();

        return match ($frequency) {
            FrequencyEnum::DAILY => $from->addDays($every),
            FrequencyEnum::WEEKLY => $from->addWeeks($every),
            FrequencyEnum::QUARTERLY => $from->addMonthsNoOverflow(3 * $every),
            FrequencyEnum::YEARLY => $from->addYearsNoOverflow($every),
            default => $from->addMonthsNoOverflow($every),
        };
    }

    /** Why the row is due now ('hours' or 'date'), or null. Whichever comes first (Q3). */
    public function dueReason(AssetPpmSchedule $schedule, ?float $currentHours, Carbon $today): ?string
    {
        if ($schedule->due_hours !== null && $currentHours !== null && $currentHours >= $schedule->due_hours) {
            return 'hours';
        }
        if ($schedule->due_date !== null && $today->gte(Carbon::parse($schedule->due_date)->startOfDay())) {
            return 'date';
        }

        return null;
    }

    public function openWorkOrder(AssetPpmSchedule $schedule): ?WorkOrder
    {
        return WorkOrder::query()
            ->where('ppm_plan_id', $schedule->ppm_plan_id)
            ->where('asset_id', $schedule->asset_id)
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->orderByDesc('id')
            ->first();
    }

    /** After a reading: create the PPMs of this machine that are now due. Returns how many. */
    public function checkMachine(Asset $machine, ?Carbon $today = null): int
    {
        $today ??= Carbon::today();
        $hours = $this->latest($machine)?->reading;
        $created = 0;
        foreach ($this->schedulesForMachine($machine, true) as $schedule) {
            $created += $this->createIfDue($this->ensureStarted($schedule, $today), $hours, $today) ? 1 : 0;
        }

        return $created;
    }

    /**
     * The daily run (ppm:generate-running-hours): start new rows, and create what is due by date
     * (or by hours, if a reading came in without a check).
     *
     * @return array{checked: int, created: int}
     */
    public function generateDue(?Carbon $today = null): array
    {
        $today ??= Carbon::today();
        $checked = 0;
        $created = 0;
        $hoursByMachine = [];

        AssetPpmSchedule::query()
            ->whereHas('plan', fn (Builder $q) => $this->machinePlans($q, true))
            ->with(['plan', 'asset'])
            ->chunkById(500, function ($rows) use (&$checked, &$created, &$hoursByMachine, $today) {
                foreach ($rows as $schedule) {
                    if (! $schedule->asset) {
                        continue;
                    }
                    $checked++;
                    $machine = $this->machineOf($schedule->asset);
                    $hoursByMachine[$machine->id] ??= $this->latest($machine)?->reading;
                    $created += $this->createIfDue($this->ensureStarted($schedule, $today), $hoursByMachine[$machine->id], $today) ? 1 : 0;
                }
            });

        return ['checked' => $checked, 'created' => $created];
    }

    /**
     * A PPM of a machine-schedule plan was finished: its count starts again for that machine only
     * (Q1), from the reading given at finishing, or the last reading on record (Q4).
     */
    public function onPpmClosed(WorkOrder $workOrder): void
    {
        if (! $workOrder->ppm_plan_id || ! $workOrder->asset_id) {
            return;
        }
        $schedule = AssetPpmSchedule::query()
            ->where('ppm_plan_id', $workOrder->ppm_plan_id)
            ->where('asset_id', $workOrder->asset_id)
            ->with(['plan', 'asset'])
            ->first();
        if (! $schedule || ! $schedule->plan || ! $schedule->asset || ! self::isMachineSchedule($schedule->plan)) {
            return;
        }

        $given = AssetMeterReading::query()->where('work_order_id', $workOrder->id)->orderByDesc('id')->first();
        $reading = $given ?? $this->latest($this->machineOf($schedule->asset));
        $doneOn = $workOrder->completed_at ? Carbon::parse($workOrder->completed_at) : now();

        $schedule->last_done_at = $doneOn->toDateString();
        if ($schedule->plan->hours_interval !== null) {
            $schedule->last_done_hours = $reading?->reading;
        }
        $this->computeDue($schedule);
        $schedule->save();

        // V7-TEMP(mobile): the app sends no reading yet; the log says when the last one on record was used.
        $this->systemLog->recordForSubject(
            SystemLogAction::PPM_MACHINE_COUNT_RESTARTED,
            $workOrder,
            null,
            [
                'last_done_at' => $schedule->last_done_at?->toDateString(),
                'last_done_hours' => $schedule->last_done_hours,
                'due_hours' => $schedule->due_hours,
                'due_date' => $schedule->due_date?->toDateString(),
            ],
            [
                'ppm_plan_id' => $schedule->ppm_plan_id,
                'reading_id' => $reading?->id,
                'reading_given_at_finish' => $given !== null,
            ]
        );
    }

    /** S6: the template's last done date and hours for one asset on a machine-schedule plan. */
    public function setLastDone(PpmPlan $plan, int $assetId, ?string $date, ?float $hours): void
    {
        $schedule = AssetPpmSchedule::query()->where('ppm_plan_id', $plan->id)->where('asset_id', $assetId)->with(['plan', 'asset'])->first();
        if (! $schedule || ! self::isMachineSchedule($plan)) {
            return;
        }
        if ($date !== null) {
            $schedule->last_done_at = $date;
        }
        if ($hours !== null) {
            $schedule->last_done_hours = $hours;
        }
        $this->ensureStarted($schedule);
    }

    /** Recompute the due points of every row of a plan whose intervals changed. */
    public function refreshPlan(PpmPlan $plan): void
    {
        if (! self::isMachineSchedule($plan)) {
            return;
        }
        AssetPpmSchedule::query()->where('ppm_plan_id', $plan->id)->with(['plan', 'asset'])->get()
            ->each(fn (AssetPpmSchedule $schedule) => $schedule->asset ? $this->ensureStarted($schedule) : null);
    }

    /** How far along the interval a row is (S4 Q3): the larger of the hours part and the date part; 1 or more = due. */
    public function progress(AssetPpmSchedule $schedule, ?float $currentHours, ?Carbon $today = null): ?float
    {
        $today ??= Carbon::today();
        $parts = [];
        $plan = $schedule->plan;
        if ($plan->hours_interval && $schedule->last_done_hours !== null && $currentHours !== null) {
            $parts[] = ($currentHours - $schedule->last_done_hours) / (int) $plan->hours_interval;
        }
        if ($schedule->due_date !== null && $schedule->last_done_at !== null) {
            $span = max(1, Carbon::parse($schedule->last_done_at)->diffInDays(Carbon::parse($schedule->due_date)));
            $parts[] = Carbon::parse($schedule->last_done_at)->diffInDays($today, false) / $span;
        }

        return $parts === [] ? null : round(max($parts), 3);
    }

    /** The machine's average running hours a day over the last 30 days of readings (display only). */
    public function hoursPerDay(Asset $machine, ?Carbon $today = null): ?float
    {
        $today ??= Carbon::today();
        $rows = AssetMeterReading::query()
            ->where('asset_id', $machine->id)
            ->where('read_at', '>=', $today->copy()->subDays(30))
            ->where('source', '!=', MeterReadingSourceEnum::METER_REPLACED)
            ->orderBy('read_at')->orderBy('id')
            ->get(['reading', 'read_at']);
        if ($rows->count() < 2) {
            return null;
        }
        $days = $rows->first()->read_at->diffInMinutes($rows->last()->read_at) / 1440;
        $hours = $rows->last()->reading - $rows->first()->reading;

        return $days >= 1 && $hours >= 0 ? round($hours / $days, 1) : null;
    }

    /**
     * One plan on one machine, as the screens show it (S5).
     *
     * @return array<string, mixed>
     */
    public function describe(AssetPpmSchedule $schedule, ?float $currentHours, ?float $hoursPerDay, ?Carbon $today = null): array
    {
        $today ??= Carbon::today();
        $plan = $schedule->plan;
        $open = $this->openWorkOrder($schedule);
        $hoursLeft = $schedule->due_hours !== null && $currentHours !== null ? round($schedule->due_hours - $currentHours, 1) : null;

        // Estimated date: by hours at the recent pace, capped by the calendar limit (display only).
        $estimate = $schedule->due_date ? Carbon::parse($schedule->due_date) : null;
        if ($hoursLeft !== null && $hoursPerDay) {
            $byHours = $today->copy()->addDays((int) ceil(max(0, $hoursLeft) / $hoursPerDay));
            $estimate = $estimate && $estimate->lt($byHours) ? $estimate : $byHours;
        }
        $progress = $this->progress($schedule, $currentHours, $today);

        return [
            'schedule_id' => $schedule->id,
            'plan' => ['id' => $plan->id, 'plan_number' => $plan->plan_number, 'name' => $plan->getTranslations('name'), 'status' => $plan->status],
            'asset' => ['id' => $schedule->asset->id, 'serial_number' => $schedule->asset->serial_number, 'name' => $schedule->asset->getTranslations('name')],
            'trigger' => self::triggerLabel($plan),
            'hours_interval' => $plan->hours_interval,
            'calendar_every' => $plan->calendar_every,
            'frequency' => $plan->frequency,
            'last_done_at' => $schedule->last_done_at?->toDateString(),
            'last_done_hours' => $schedule->last_done_hours,
            'due_hours' => $schedule->due_hours,
            'due_date' => $schedule->due_date?->toDateString(),
            'hours_left' => $hoursLeft,
            'progress' => $progress,
            'state' => $progress === null ? 'not_started' : ($progress >= 1 ? 'due' : ($progress >= 0.9 ? 'due_soon' : 'ok')),
            'estimated_due_date' => $estimate?->toDateString(),
            'open_work_order' => $open ? ['id' => $open->id, 'wo_number' => $open->wo_number, 'status' => $open->status] : null,
        ];
    }

    private function machinePlans(Builder $query, bool $activeOnly): Builder
    {
        $query->where(fn (Builder $q) => $q->whereNotNull('hours_interval')->orWhereNotNull('calendar_every'));
        if ($activeOnly) {
            $query->where('status', PpmPlanStatusEnum::ACTIVE);
        }

        return $query;
    }

    private function createIfDue(AssetPpmSchedule $schedule, ?float $hours, Carbon $today): bool
    {
        $reason = $this->dueReason($schedule, $hours, $today);
        if ($reason === null || $this->openWorkOrder($schedule)) {
            return false; // Q3: one open work order per plan and machine
        }

        $dueDate = $today->toDateString();
        if (WorkOrder::withTrashed()->where('ppm_plan_id', $schedule->ppm_plan_id)
            ->where('asset_id', $schedule->asset_id)->where('ppm_due_date', $dueDate)->exists()) {
            return false; // one PPM a day per plan and machine (unique key of work_orders)
        }

        $plan = $schedule->plan;
        $asset = $schedule->asset;
        $siteId = (int) $asset->site_id;
        // Merge #15 (owner, Dec 22): as Phase 1's classic generator, the hidden System account creates
        // the order and the order takes the plan's department (an old plan with none: Maintenance, P1-29).
        $createdBy = User::systemAccountId();
        $companyId = $plan->department_id === null ? \App\Models\Site::query()->whereKey($siteId)->value('company_id') : null;
        $departmentId = $plan->department_id !== null
            ? (int) $plan->department_id
            : ($companyId !== null ? \App\Support\MaintenanceDepartment::id((int) $companyId) : null);
        if ($siteId <= 0 || ! $createdBy) {
            Log::warning('ppm.running_hours.skipped', ['schedule_id' => $schedule->id, 'site_id' => $siteId]);

            return false;
        }

        $buildingId = Building::query()->where('site_id', $siteId)->orderBy('id')->value('id');
        $floorId = $buildingId ? Floor::query()->where('building_id', $buildingId)->orderBy('id')->value('id') : null;
        $dueAt = Carbon::parse($dueDate)->startOfDay();
        $assignExpires = $plan->assign_due_days !== null
            ? $dueAt->copy()->addDays((int) $plan->assign_due_days)->addMinute()
            : null;
        $name = $plan->getTranslation('name', 'en') ?: $plan->plan_number;
        $why = $reason === 'hours'
            ? sprintf('due at %s h', rtrim(rtrim(number_format((float) $schedule->due_hours, 1, '.', ''), '0'), '.'))
            : 'due '.Carbon::parse($schedule->due_date)->toDateString();

        // Owner decision (Dec 22): as the classic generator (P1-34, CLS-08), a machine that none of
        // the plan's checklists covers gets no work order, since it would have no steps. Logged.
        $taskIds = $plan->checklists()->with('maintenanceTasks:id,checklist_id')->get()
            ->filter(fn ($checklist) => AssetCategoryHierarchy::checklistAppliesToAsset($checklist, $asset))
            ->flatMap(fn ($checklist) => $checklist->maintenanceTasks->pluck('id'))
            ->unique()->values()->all();
        if ($taskIds === []) {
            Log::warning('ppm.running_hours.skipped', [
                'schedule_id' => $schedule->id,
                'plan_id' => $plan->id,
                'asset_id' => $asset->id,
                'reason' => 'no_checklist_tasks',
            ]);

            return false;
        }

        $data = [
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => $dueDate,
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'site_id' => $siteId,
            'building_id' => $buildingId,
            'floor_id' => $floorId,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'department_id' => $departmentId,
            'department_category_id' => $plan->department_category_id,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => "PPM: {$plan->plan_number} – {$name} ({$why})",
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $createdBy,
            'asset_id' => $asset->id,
            'target_resolution_at' => $assignExpires ?? $dueAt->copy()->addMinute(),
            'assignment_expires_at' => $assignExpires,
        ];

        $workOrder = $this->createNumbered($data, $taskIds);

        Log::info('ppm.running_hours.created', [
            'plan_id' => $plan->id, 'asset_id' => $asset->id, 'work_order_id' => $workOrder->id,
            'reason' => $reason, 'hours' => $hours, 'due_hours' => $schedule->due_hours,
            'due_date' => $schedule->due_date?->toDateString(),
        ]);

        return true;
    }

    /**
     * Create the work order and attach its checklist tasks in one transaction, numbered as Phase 1's
     * WorkOrderService::createPpm() does (P1-26): the locked per-year counter, and on a clash on
     * wo_number (a number set by hand or imported) a fresh number, up to five tries. A clash on the
     * PPM cycle index is a real duplicate and is thrown (cleanup of Dec 23).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, int>  $taskIds
     */
    private function createNumbered(array $data, array $taskIds): WorkOrder
    {
        $attempts = 5;
        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $data['wo_number'] = WorkOrder::generateNextWoNumber($attempt > 1);

            try {
                return DB::transaction(function () use ($data, $taskIds) {
                    $workOrder = WorkOrder::query()->create($data);
                    if ($taskIds !== []) {
                        $workOrder->maintenanceTasks()->attach(array_fill_keys($taskIds, [
                            'completed' => false, 'completed_at' => null, 'completed_by' => null, 'notes' => null,
                        ]));
                    }

                    return $workOrder;
                });
            } catch (QueryException $exception) {
                if ($attempt === $attempts || ! WorkOrder::isDuplicateWoNumberQueryException($exception)) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Failed to create a machine PPM work order with a unique wo_number.');
    }

    private function clean(?string $text): ?string
    {
        $text = $text !== null ? trim($text) : '';

        return $text === '' ? null : mb_substr($text, 0, 255);
    }
}
