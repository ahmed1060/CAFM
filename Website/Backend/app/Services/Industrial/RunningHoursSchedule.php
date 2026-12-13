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
 * V7-TEMP(P1-26): work orders are numbered and created the way the classic generator does today.
 * V7-TEMP(P1-32): the work order gets no department, as the classic generator does today.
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

        if ($plan->hours_interval !== null && $schedule->last_done_hours === null) {
            $latest = $this->latest($this->machineOf($schedule->asset));
            if ($latest) {
                $schedule->last_done_hours = $latest->reading;
            }
        }
        if ($schedule->last_done_at === null) {
            $schedule->last_done_at = $plan->start_date ? Carbon::parse($plan->start_date) : $today;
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

    /** Recompute the due points of every row of a plan whose intervals changed. */
    public function refreshPlan(PpmPlan $plan): void
    {
        if (! self::isMachineSchedule($plan)) {
            return;
        }
        AssetPpmSchedule::query()->where('ppm_plan_id', $plan->id)->with(['plan', 'asset'])->get()
            ->each(fn (AssetPpmSchedule $schedule) => $schedule->asset ? $this->ensureStarted($schedule) : null);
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
        $createdBy = User::query()->value('id'); // V7-TEMP(P1-26): as the classic generator does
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

        $workOrder = WorkOrder::query()->create([
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => $dueDate,
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'site_id' => $siteId,
            'building_id' => $buildingId,
            'floor_id' => $floorId,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => "PPM: {$plan->plan_number} – {$name} ({$why})",
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $createdBy,
            'asset_id' => $asset->id,
            'wo_number' => WorkOrder::generateNextWoNumber(),
            'target_resolution_at' => $assignExpires ?? $dueAt->copy()->addMinute(),
            'assignment_expires_at' => $assignExpires,
        ]);

        $taskIds = $plan->checklists()->with('maintenanceTasks:id,checklist_id')->get()
            ->filter(fn ($checklist) => AssetCategoryHierarchy::checklistAppliesToAsset($checklist, $asset))
            ->flatMap(fn ($checklist) => $checklist->maintenanceTasks->pluck('id'))
            ->unique()->values()->all();
        if ($taskIds !== []) {
            $workOrder->maintenanceTasks()->attach(array_fill_keys($taskIds, [
                'completed' => false, 'completed_at' => null, 'completed_by' => null, 'notes' => null,
            ]));
        }

        Log::info('ppm.running_hours.created', [
            'plan_id' => $plan->id, 'asset_id' => $asset->id, 'work_order_id' => $workOrder->id,
            'reason' => $reason, 'hours' => $hours, 'due_hours' => $schedule->due_hours,
            'due_date' => $schedule->due_date?->toDateString(),
        ]);

        return true;
    }

    private function clean(?string $text): ?string
    {
        $text = $text !== null ? trim($text) : '';

        return $text === '' ? null : mb_substr($text, 0, 255);
    }
}
