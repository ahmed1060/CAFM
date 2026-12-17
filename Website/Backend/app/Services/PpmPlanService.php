<?php

namespace App\Services;

use App\Enums\PpmPlanStatusEnum;
use App\Enums\SystemLogAction;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\PpmPlan;
use App\Models\User;
use App\Models\WorkOrder;
use App\Repositories\PpmPlanRepository;
use App\Support\NumberSequence;
use App\Support\PpmPlanDepartment;
use App\Support\PpmSchedule;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PpmPlanService extends BaseService
{
    /**
     * PPM plan service constructor.
     *
     * @param  \App\Repositories\PpmPlanRepository $ppmPlanRepository
     */
    public function __construct(
        private PpmPlanRepository $ppmPlanRepository
    ) {
        parent::__construct($ppmPlanRepository);
    }

    public function stats(callable $siteScope): array
    {
        $plans = PpmPlan::query();
        $siteScope($plans);

        $active = (clone $plans)->where('status', PpmPlanStatusEnum::ACTIVE);
        $today = now();

        return [
            'total' => $plans->count(),
            'active' => $active->count(),
            'overdue' => (clone $active)->whereDate('next_due', '<', $today->toDateString())->count(),
            'due_this_week' => (clone $active)->whereBetween('next_due', [
                $today->copy()->startOfWeek()->toDateString(),
                $today->copy()->endOfWeek()->toDateString(),
            ])->count(),
        ];
    }

    /**
     * Create a new PPM plan with auto-generated plan number.
     *
     * @param  array $data
     * @return \App\Models\PpmPlan
     */
    public function create($data)
    {
        $data = $this->normalizeScheduleDates($data);

        // P1-26: record who created the plan. The creator is also its first editor.
        $data['created_by'] = $data['created_by'] ?? Auth::id();
        $data['updated_by'] = $data['created_by'];

        $autoGenerate = empty($data['plan_number']);

        // Retry when parallel imports race on the same next sequence.
        $attempts = $autoGenerate ? 5 : 1;
        $lastException = null;

        for ($i = 0; $i < $attempts; $i++) {
            if ($autoGenerate) {
                $data['plan_number'] = $this->generatePlanNumber($i > 0);
            }

            try {
                return parent::create($data);
            } catch (\Illuminate\Database\QueryException $e) {
                $lastException = $e;
                if (! $autoGenerate || ! $this->isDuplicatePlanNumberException($e)) {
                    throw $e;
                }
            }
        }

        throw $lastException;
    }

    /**
     * P1-26: every edit through the service records who made it. The PPM generator moves
     * next_due on its own and does not come through here, so it never shows as an editor.
     *
     * @param  \App\Models\PpmPlan  $model
     * @param  array<string, mixed>  $data
     */
    public function update($model, array $data)
    {
        if (Auth::id() !== null) {
            $data['updated_by'] = Auth::id();
        }

        $data = $this->rescheduleForUpdate($model, $data);

        $departmentBefore = [$model->department_id, $model->department_category_id];
        // An edit that leaves the department alone needs no work order changes.
        $plan = parent::update($model, $data);

        // P1-32 (B5): open PPM work orders follow the plan to its new department.
        $plan = $plan->fresh() ?? $plan;
        if ([$plan->department_id, $plan->department_category_id] !== $departmentBefore) {
            app(WorkOrderService::class)->followPlanDepartment($plan, Auth::user());
        }

        return $plan;
    }

    /**
     * P1-34 (INT-22): deleting a plan takes its unstarted open work orders (Submitted or
     * Assigned) with it. If any open order has been started (responding, in progress, on hold,
     * reassigned, overdue or waiting for review), the delete is refused and nothing changes.
     *
     * @param  PpmPlan  $model
     */
    public function delete($model, bool $force_delete = false)
    {
        DB::transaction(function () use ($model, $force_delete) {
            $openOrders = WorkOrder::query()
                ->where('ppm_plan_id', $model->getKey())
                ->where('work_order_type', WorkOrderTypeEnum::PPM)
                ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
                ->lockForUpdate()
                ->get();

            $unstarted = [WorkOrderStatusEnum::SUBMITTED, WorkOrderStatusEnum::ASSIGNED];
            $started = $openOrders->reject(fn (WorkOrder $order) => in_array((int) $order->status, $unstarted, true));
            if ($started->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'ppm_plan' => 'This PPM plan has '.$started->count().' work order(s) already started. Close them before deleting the plan.',
                ]);
            }

            $logs = app(SystemLogService::class);
            foreach ($openOrders as $order) {
                $before = $order->systemLogSnapshot();
                $order->delete();
                $logs->recordForSubject(
                    SystemLogAction::WORK_ORDER_DELETED,
                    $order,
                    $before,
                    null,
                    ['stream' => 'ppm', 'reason' => 'ppm_plan_deleted', 'ppm_plan_id' => (int) $model->getKey()]
                );
            }

            parent::delete($model, $force_delete);
        });
    }

    /**
     * P1-32 (D3): check the department for an edit, using the plan's current site, department
     * and category for whatever the edit leaves out. A new department without a category clears
     * the old category, since categories belong to one department.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function withCheckedDepartment(PpmPlan $plan, array $data, ?User $actor): array
    {
        $siteId = array_key_exists('site_id', $data)
            ? ($data['site_id'] !== null ? (int) $data['site_id'] : null)
            : $plan->site_id;
        $departmentId = array_key_exists('department_id', $data)
            ? (int) $data['department_id']
            : $plan->department_id;

        $departmentChanged = $departmentId !== $plan->department_id;
        if (! array_key_exists('department_category_id', $data) && $departmentChanged) {
            $data['department_category_id'] = null;
        }
        $categoryId = array_key_exists('department_category_id', $data)
            ? ($data['department_category_id'] !== null ? (int) $data['department_category_id'] : null)
            : $plan->department_category_id;

        $needsCheck = $plan->department_id === null
            || $departmentChanged
            || $siteId !== $plan->site_id
            || $categoryId !== $plan->department_category_id;

        if ($needsCheck) {
            PpmPlanDepartment::assert($departmentId, $categoryId, $siteId, $actor);
        }

        return $data;
    }

    /**
     * P1-34 (INT-11): a new frequency or start date moves next_due to the new schedule, unless
     * the edit sets next_due itself. (INT-05) An Active plan must end up with a next_due.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function rescheduleForUpdate(PpmPlan $plan, array $data): array
    {
        $frequency = array_key_exists('frequency', $data) && $data['frequency'] !== null
            ? (int) $data['frequency']
            : ($plan->frequency !== null ? (int) $plan->frequency : null);
        $startDate = array_key_exists('start_date', $data)
            ? (! empty($data['start_date']) ? Carbon::parse((string) $data['start_date'])->toDateString() : null)
            : ($plan->start_date !== null ? Carbon::parse((string) $plan->start_date)->toDateString() : null);

        $frequencyChanged = $frequency !== ($plan->frequency !== null ? (int) $plan->frequency : null);
        $oldStart = $plan->start_date !== null ? Carbon::parse((string) $plan->start_date)->toDateString() : null;
        $startChanged = $startDate !== $oldStart;
        $nextDueSent = array_key_exists('next_due', $data) && ! empty($data['next_due']);

        if (($frequencyChanged || $startChanged) && ! $nextDueSent && $frequency !== null) {
            $anchor = $startDate
                ?? ($plan->last_completed !== null ? Carbon::parse((string) $plan->last_completed)->toDateString() : null)
                ?? ($plan->next_due !== null ? Carbon::parse((string) $plan->next_due)->toDateString() : null);
            if ($anchor !== null) {
                $data['next_due'] = $this->calculateNextDueFromStartDate($anchor, $frequency);
            }
        }

        $status = array_key_exists('status', $data) ? (int) $data['status'] : (int) $plan->status;
        $nextDue = array_key_exists('next_due', $data) ? $data['next_due'] : $plan->next_due;
        // Only an edit of the schedule or the status is checked, so an older plan that breaks the
        // rule can still be renamed (health:lifecycle --fix repairs those plans).
        $touchesSchedule = array_intersect(['status', 'start_date', 'next_due', 'frequency'], array_keys($data)) !== [];
        if ($touchesSchedule && $status === PpmPlanStatusEnum::ACTIVE && empty($nextDue)) {
            if ($startDate !== null && $frequency !== null) {
                $data['next_due'] = $this->calculateNextDueFromStartDate($startDate, $frequency);
            } else {
                throw ValidationException::withMessages(['start_date' => 'An active plan needs a start date.']);
            }
        }

        return $data;
    }

    /**
     * Persist start_date and derive next_due when only the schedule anchor is provided.
     *
     * @param  array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function normalizeScheduleDates(array $data): array
    {
        $hasStart = ! empty($data['start_date']);
        $hasNextDue = ! empty($data['next_due']);

        // Legacy create form sent the Start Date field as next_due only.
        if (! $hasStart && $hasNextDue) {
            $data['start_date'] = $data['next_due'];
            $hasStart = true;
        }

        if ($hasStart && ! $hasNextDue && ! empty($data['frequency'])) {
            $data['next_due'] = $this->calculateNextDueFromStartDate(
                (string) $data['start_date'],
                (int) $data['frequency']
            );
        }

        return $data;
    }

    /**
     * Derive the first next_due from the schedule start_date.
     *
     * First Open PPM opens on start_date when that day is today or in the future.
     * If start_date is in the past, roll forward by frequency until next_due is today or later.
     * Later cycles are driven by advancing next_due after each generation.
     */
    public function calculateNextDueFromStartDate(string $startDate, int $frequency): string
    {
        // P1-28 (DB-08): counted from start_date without month overflow (31 Jan -> 28/29 Feb -> 31 Mar).
        return PpmSchedule::firstOnOrAfter(Carbon::parse($startDate), $frequency, Carbon::today())->toDateString();
    }

    /**
     * Generate plan number in format: PPM-{YEAR}-{SEQUENCE}
     * Example: PPM-2026-001
     *
     * Uses the base table (no SoftDeletes scope) because the unique index
     * still applies to soft-deleted rows. Skipping them regenerates a taken
     * number and fails the insert after delete → re-import.
     *
     * @return string
     */
    private function generatePlanNumber(bool $catchUp = false): string
    {
        $year = date('Y');
        $prefix = "PPM-{$year}-";

        // P1-26 (PERF-04): taken from a per-year counter under a lock. The floor is read with
        // DB::table so soft-deleted plans count too; released numbers (PPM-2026-001__del__12)
        // are left out of the floor.
        $sequence = NumberSequence::next(
            "ppm_plans:{$year}",
            fn (): int => (int) (DB::table('ppm_plans')
                ->where('plan_number', 'like', $prefix . '%')
                ->where('plan_number', 'not like', '%__del__%')
                ->max(DB::raw('CAST(SUBSTRING_INDEX(plan_number, "-", -1) AS UNSIGNED)')) ?? 0),
            $catchUp
        );

        return sprintf('PPM-%s-%03d', $year, $sequence);
    }

    private function isDuplicatePlanNumberException(\Illuminate\Database\QueryException $exception): bool
    {
        if ($exception->getCode() !== '23000') {
            return false;
        }

        return str_contains($exception->getMessage(), 'plan_number')
            || str_contains($exception->getMessage(), 'ppm_plans_plan_number_unique')
            || str_contains($exception->getMessage(), 'Duplicate entry');
    }

    /**
     * Eager-load work orders for each plan so completion can be computed from
     * work_order_maintenance_tasks (same pivot logic as Open PPM detail).
     *
     * Uses current schedule: WO ppm_due_date matches plan next_due. If that
     * yields no tasks, falls back to WOs whose ppm_due_date matches last_completed.
     *
     * @param  \Illuminate\Database\Eloquent\Collection|\Illuminate\Contracts\Pagination\LengthAwarePaginator|array<int, \App\Models\PpmPlan>|\App\Models\PpmPlan  $plans
     */
    public function loadScheduleCompletionForPlans(Collection|LengthAwarePaginator|array|PpmPlan $plans): void
    {
        if ($plans instanceof PpmPlan) {
            $collection = Collection::wrap([$plans]);
        } elseif ($plans instanceof LengthAwarePaginator) {
            $collection = $plans->getCollection();
        } elseif (is_array($plans)) {
            $collection = Collection::wrap($plans);
        } else {
            $collection = $plans;
        }

        if ($collection->isEmpty()) {
            return;
        }

        $planIds = $collection->pluck('id')->filter()->values()->all();
        if ($planIds === []) {
            return;
        }

        $currentByPlan = WorkOrder::query()
            ->join('ppm_plans', 'ppm_plans.id', '=', 'work_orders.ppm_plan_id')
            ->where('work_orders.work_order_type', WorkOrderTypeEnum::PPM)
            ->whereIn('work_orders.ppm_plan_id', $planIds)
            ->whereColumn('work_orders.ppm_due_date', 'ppm_plans.next_due')
            ->select('work_orders.*')
            ->with('maintenanceTasks')
            ->get()
            ->groupBy('ppm_plan_id');

        foreach ($collection as $plan) {
            $plan->setRelation(
                'current_schedule_work_orders',
                $currentByPlan->get($plan->id, collect())
            );
        }

        $fallbackIds = $collection->filter(function (PpmPlan $plan) {
            $wos = $plan->relationLoaded('current_schedule_work_orders')
                ? $plan->getRelation('current_schedule_work_orders')
                : collect();

            return $this->countTaskRows($wos) === 0 && $plan->last_completed !== null;
        })->pluck('id')->values()->all();

        if ($fallbackIds === []) {
            return;
        }

        $fallbackByPlan = WorkOrder::query()
            ->join('ppm_plans', 'ppm_plans.id', '=', 'work_orders.ppm_plan_id')
            ->where('work_orders.work_order_type', WorkOrderTypeEnum::PPM)
            ->whereIn('work_orders.ppm_plan_id', $fallbackIds)
            ->whereColumn('work_orders.ppm_due_date', 'ppm_plans.last_completed')
            ->select('work_orders.*')
            ->with('maintenanceTasks')
            ->get()
            ->groupBy('ppm_plan_id');

        foreach ($collection as $plan) {
            if (! in_array($plan->id, $fallbackIds, true)) {
                continue;
            }
            $plan->setRelation(
                'current_schedule_work_orders',
                $fallbackByPlan->get($plan->id, collect())
            );
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\WorkOrder>  $workOrders
     */
    private function countTaskRows(Collection $workOrders): int
    {
        $n = 0;
        foreach ($workOrders as $wo) {
            $n += $wo->relationLoaded('maintenanceTasks')
                ? $wo->maintenanceTasks->count()
                : 0;
        }

        return $n;
    }
}
