<?php

namespace App\Console\Commands;

use App\Enums\PpmPlanStatusEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Models\Asset;
use App\Models\PpmPlan;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\WorkOrderService;
use App\Support\AssetCategoryHierarchy;
use App\Support\MaintenanceDepartment;
use App\Support\PpmGenerationDigest;
use App\Support\PpmSchedule;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeneratePpmWorkOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ppm:generate-work-orders
                            {--chunk=1000 : Number of plans to process per chunk}
                            {--lock_seconds=300 : Max seconds to hold the lock}
                            {--max_backlog_days=7 : Skip WO creation when next_due is older than this many days; still advance next_due. Use 0 to always create.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate work orders for PPM plans that are due (idempotent, distributed lock).';

    private WorkOrderService $workOrderService;

    private PpmGenerationDigest $digest;

    /** @var array<int, array<int, int>> category id => its subtree ids as keys, filled per run */
    private array $categoryScopes = [];

    public function handle(WorkOrderService $workOrderService): int
    {
        $this->categoryScopes = [];
        $this->workOrderService = $workOrderService;
        $this->digest = new PpmGenerationDigest();

        $lockName = 'ppm_generate_work_orders';
        $lockSeconds = (int) $this->option('lock_seconds');

        $lock = Cache::lock($lockName, $lockSeconds);

        if (! $lock->get()) {
            $this->warn('Another instance is already running. Exit.');

            return self::FAILURE;
        }

        try {
            $chunkSize = (int) $this->option('chunk');
            $maxBacklogDays = max(0, (int) $this->option('max_backlog_days'));
            $today = Carbon::today();
            $todayString = $today->toDateString();

            $query = PpmPlan::query()
                ->where('status', PpmPlanStatusEnum::ACTIVE)
                // P1-27 (DB-04, owner decision 15 Dec): only Active and Under maintenance
                // sites get PPM work orders; archived or deleted sites never do.
                ->whereHas('site', fn ($site) => $site
                    ->whereNull('archived_at')
                    ->whereIn('status', [SiteStatusEnum::ACTIVE, SiteStatusEnum::UNDER_MAINTENANCE]))
                ->whereNotNull('next_due')
                ->where('next_due', '<=', $todayString)
                ->orderBy('id');

            $this->info("Looking for PPM plans with next_due <= {$todayString} (max_backlog_days={$maxBacklogDays})");
            $plansCount = $query->count();
            $this->info("Found {$plansCount} PPM plan(s) due today or earlier");

            $createdPlans = 0;
            $skippedPlans = 0;
            $heldPlans = 0;
            $backlogSkippedPlans = 0;
            $createdWorkOrders = 0;

            $query->chunkById($chunkSize, function ($plans) use (
                &$createdPlans,
                &$skippedPlans,
                &$heldPlans,
                &$backlogSkippedPlans,
                &$createdWorkOrders,
                $today,
                $maxBacklogDays
            ) {
                foreach ($plans as $plan) {
                    // P1-39 (PERF-03): the asset count is logged by processPlan from the loaded assets.
                    $this->info("Processing PPM plan ID={$plan->id}, next_due={$plan->next_due}");

                    $result = $this->processPlan($plan, $createdWorkOrders, $today, $maxBacklogDays);

                    if ($result === 'created') {
                        $createdPlans++;
                    } elseif ($result === 'held') {
                        $heldPlans++;
                    } elseif ($result === 'backlog_skipped') {
                        $backlogSkippedPlans++;
                        $skippedPlans++;
                    } else {
                        $skippedPlans++;
                    }
                }
            });

            // P1-32 (FRM-16): one notice per site and department for the new orders.
            $systemAccountId = $this->resolveCreatedBy();
            $notices = $this->digest->send($systemAccountId !== null ? User::query()->find($systemAccountId) : null);
            $this->info("Sent {$notices} new PPM notice(s).");

            $this->info(
                "Done. Plans: {$createdPlans} created WOs, {$skippedPlans} skipped"
                ." ({$backlogSkippedPlans} backlog), {$heldPlans} held for a retry, total work orders created: {$createdWorkOrders}."
            );

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    /**
     * Process a single PPM plan: create a WO for each asset unless that cycle already has one
     * (idempotent), then advance next_due.
     *
     * P1-26 (BE-05): when any asset's work order could not be created, next_due is NOT advanced,
     * so the next run tries that cycle again (assets already done are found as duplicates).
     *
     * @param  int  $createdWorkOrdersCount  Reference to count total work orders created
     * @return string 'created'|'skipped'|'backlog_skipped'|'held'
     */
    private function processPlan(PpmPlan $plan, int &$createdWorkOrdersCount, Carbon $asOfDate, int $maxBacklogDays): string
    {
        $dueDate = $plan->next_due instanceof Carbon
            ? $plan->next_due->toDateString()
            : (string) $plan->next_due;

        $assets = $this->assetsAtPlanSite($plan, $plan->assets()->get(), $dueDate);
        $assetsCount = $assets->count();
        $daysLate = $this->daysLate($dueDate, $asOfDate);

        if ($assets->isEmpty()) {
            $this->warn("PPM plan id={$plan->id} has no assets. Advancing next_due only.");
            $this->advanceNextDue($plan, $asOfDate, 'no_assets');

            return 'skipped';
        }

        // Stale backlog: do not flood the system with late WOs (especially daily plans).
        if ($maxBacklogDays > 0 && $daysLate > $maxBacklogDays) {
            $this->warn(
                "PPM plan id={$plan->id} due={$dueDate} is {$daysLate} day(s) late"
                ." (max_backlog_days={$maxBacklogDays}). Skipping WO creation for {$assetsCount} asset(s); advancing next_due."
            );
            Log::warning('ppm.generate.backlog_skipped', [
                'plan_id' => $plan->id,
                'plan_number' => $plan->plan_number,
                'due_date' => $dueDate,
                'days_late' => $daysLate,
                'max_backlog_days' => $maxBacklogDays,
                'assets_count' => $assetsCount,
                'frequency' => $plan->frequency,
            ]);
            $this->advanceNextDue($plan, $asOfDate, 'backlog_skipped');

            return 'backlog_skipped';
        }

        $createdBy = $this->resolveCreatedBy();
        if (! $createdBy) {
            $this->error("No user for created_by. PPM plan id={$plan->id} keeps next_due={$dueDate} for a retry.");
            Log::error('ppm.generate.next_due_held', [
                'plan_id' => $plan->id,
                'plan_number' => $plan->plan_number,
                'due_date' => $dueDate,
                'reason' => 'no_created_by_user',
            ]);

            return 'held';
        }

        // P1-32 (D3, D5): the work orders do the plan's department's work. A plan saved before
        // departments were required gets its company's Maintenance department.
        $departmentId = $this->resolvePlanDepartment($plan);

        $planChecklists = $plan->checklists()
            ->with(['maintenanceTasks:id,checklist_id', 'sites:id'])
            ->get();

        // P1-33 (INT-02): a checklist for another site is left out and logged.
        if ($plan->site_id !== null) {
            $planChecklists = $planChecklists->filter(function ($checklist) use ($plan, $dueDate) {
                if ($checklist->sites->contains('id', (int) $plan->site_id)) {
                    return true;
                }

                $this->warn("Checklist id={$checklist->id} is not offered at the site of PPM plan id={$plan->id}. Left out.");
                Log::warning('ppm.generate.checklist_skipped', [
                    'plan_id' => $plan->id,
                    'checklist_id' => $checklist->id,
                    'due_date' => $dueDate,
                    'reason' => 'checklist_at_other_site',
                ]);

                return false;
            })->values();
        }

        $planName = $plan->getTranslation('name', 'en') ?: $plan->plan_number;
        $dueDateCarbon = Carbon::parse($dueDate)->startOfDay();
        $assignDueDays = $plan->assign_due_days !== null ? (int) $plan->assign_due_days : null;
        $assignmentExpiresAt = $assignDueDays !== null
            ? $dueDateCarbon->copy()->addDays($assignDueDays)->startOfDay()->addMinute()
            : null;
        // Due-by for UI/SLA: 12:01 AM on the due/assign-window day (before next Open PPM cron).
        $targetResolutionAt = $assignmentExpiresAt ?? $dueDateCarbon->copy()->startOfDay()->addMinute();

        $createdCount = 0;
        $skippedCount = 0;
        $errorCount = 0;

        // P1-39 (PERF-03): one query for every work order this cycle already has, not one per asset.
        $existingCycleOrders = WorkOrder::withTrashed()
            ->where('ppm_plan_id', $plan->id)
            ->where('ppm_due_date', $dueDate)
            ->whereIn('asset_id', $assets->pluck('id')->all())
            ->get()
            ->keyBy('asset_id');

        foreach ($assets as $asset) {
            try {
                $maintenanceTaskSyncData = $this->buildMaintenanceTaskSyncDataForAsset($planChecklists, $asset);

                $existingWo = $existingCycleOrders->get($asset->id);

                if ($existingWo) {
                    $this->skipExistingCycle($existingWo, $plan, $asset, $dueDate, $maintenanceTaskSyncData);
                    $skippedCount++;

                    continue;
                }

                // P1-34 (CLS-08): an asset that none of the plan's checklists covers would get a
                // work order with no tasks, which nobody can complete. Skip it and log why.
                if ($maintenanceTaskSyncData === []) {
                    $this->warn("Asset id={$asset->id} has no checklist tasks in PPM plan id={$plan->id}. Skipped.");
                    Log::warning('ppm.generate.asset_skipped', [
                        'plan_id' => $plan->id,
                        'asset_id' => $asset->id,
                        'due_date' => $dueDate,
                        'reason' => 'no_checklist_tasks',
                    ]);
                    $skippedCount++;

                    continue;
                }

                $location = $this->resolveLocationForAsset($asset);
                if (! $location) {
                    $this->warn("Asset id={$asset->id} has no site_id. Skipped.");
                    Log::warning('ppm.generate.asset_skipped', [
                        'plan_id' => $plan->id,
                        'asset_id' => $asset->id,
                        'due_date' => $dueDate,
                        'reason' => 'asset_without_site',
                    ]);
                    $skippedCount++;

                    continue;
                }

                $description = "PPM: {$plan->plan_number} – {$planName} (due {$dueDate})";

                $data = [
                    'ppm_plan_id' => $plan->id,
                    'ppm_due_date' => $dueDate,
                    'site_id' => $location['site_id'],
                    'building_id' => $location['building_id'],
                    'floor_id' => $location['floor_id'],
                    'department_id' => $departmentId,
                    'department_category_id' => $plan->department_category_id,
                    'priority' => WorkOrderPriorityEnum::MEDIUM,
                    'description' => $description,
                    'created_by' => $createdBy,
                    'reported_by' => null,
                    'assigned_to' => null,
                    'asset_id' => $asset->id,
                    'target_response_at' => null,
                    'target_resolution_at' => $targetResolutionAt,
                    'assignment_expires_at' => $assignmentExpiresAt,
                ];

                try {
                    // P1-26 (BE-05): created through the service, which retries a wo_number clash
                    // and writes the history row and the system log with the order and its tasks.
                    $workOrder = $this->workOrderService->createPpm($data, $maintenanceTaskSyncData);
                    $this->digest->add($workOrder);
                    $createdCount++;
                    $createdWorkOrdersCount++;
                    $this->info("Created work order for PPM plan {$plan->id}, asset {$asset->id}");

                    if ($maintenanceTaskSyncData !== []) {
                        $this->info('  → Linked '.count($maintenanceTaskSyncData)." maintenance task(s) to work order {$workOrder->id}");
                    }
                } catch (UniqueConstraintViolationException $e) {
                    // Only a clash on the cycle index is a real duplicate. Anything else is a failure.
                    $existingWo = $this->isPpmCycleClash($e) ? $this->findCycleWorkOrder($plan, $asset, $dueDate) : null;

                    if (! $existingWo) {
                        throw $e;
                    }

                    $this->skipExistingCycle($existingWo, $plan, $asset, $dueDate, $maintenanceTaskSyncData);
                    $skippedCount++;
                }
            } catch (Throwable $e) {
                $errorCount++;
                $this->error("Asset id={$asset->id} failed for plan id={$plan->id}: {$e->getMessage()}");
                Log::error('ppm.generate.asset_failed', [
                    'plan_id' => $plan->id,
                    'asset_id' => $asset->id,
                    'due_date' => $dueDate,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $context = [
            'assets_count' => $assetsCount,
            'created_count' => $createdCount,
            'skipped_count' => $skippedCount,
            'error_count' => $errorCount,
            'days_late' => $daysLate,
        ];

        // P1-26 (BE-05): a failed creation keeps next_due, so the next run tries this cycle again.
        if ($errorCount > 0) {
            $this->warn("PPM plan id={$plan->id} keeps next_due={$dueDate}: {$errorCount} work order(s) failed and will be retried.");
            Log::warning('ppm.generate.next_due_held', array_merge([
                'plan_id' => $plan->id,
                'plan_number' => $plan->plan_number,
                'due_date' => $dueDate,
                'reason' => 'creation_failed',
            ], $context));

            return 'held';
        }

        $this->advanceNextDue($plan, $asOfDate, 'processed', $context);

        return $createdCount > 0 ? 'created' : 'skipped';
    }

    /**
     * P1-33 (INT-02): an asset at another site than the plan's gets no work order; it is logged.
     */
    private function assetsAtPlanSite(PpmPlan $plan, $assets, string $dueDate)
    {
        if ($plan->site_id === null) {
            return $assets;
        }

        return $assets->filter(function (Asset $asset) use ($plan, $dueDate) {
            if ((int) $asset->site_id === (int) $plan->site_id) {
                return true;
            }

            $this->warn("Asset id={$asset->id} is not at the site of PPM plan id={$plan->id}. Skipped.");
            Log::warning('ppm.generate.asset_skipped', [
                'plan_id' => $plan->id,
                'asset_id' => $asset->id,
                'due_date' => $dueDate,
                'reason' => 'asset_at_other_site',
            ]);

            return false;
        })->values();
    }

    private function findCycleWorkOrder(PpmPlan $plan, Asset $asset, string $dueDate): ?WorkOrder
    {
        return WorkOrder::withTrashed()
            ->where('ppm_plan_id', $plan->id)
            ->where('asset_id', $asset->id)
            ->where('ppm_due_date', $dueDate)
            ->first();
    }

    /**
     * The cycle already has its work order: fill in any missing checklist tasks and log the skip.
     *
     * @param  array<int, array<string, mixed>>  $maintenanceTaskSyncData
     */
    private function skipExistingCycle(WorkOrder $existingWo, PpmPlan $plan, Asset $asset, string $dueDate, array $maintenanceTaskSyncData): void
    {
        $tasksLinked = $existingWo->trashed() ? 0 : $this->attachMissingMaintenanceTasksToWorkOrder($existingWo, $maintenanceTaskSyncData);
        if ($tasksLinked > 0) {
            $this->info("  → Backfilled {$tasksLinked} maintenance task(s) to existing work order {$existingWo->id}");
        }

        $this->warn("Work order already exists: WO ID={$existingWo->id}, Plan={$plan->id}, Asset={$asset->id}, Due={$dueDate}");
        Log::info('ppm.generate.asset_skipped', [
            'plan_id' => $plan->id,
            'asset_id' => $asset->id,
            'due_date' => $dueDate,
            'reason' => 'already_exists',
            'work_order_id' => $existingWo->id,
            'tasks_backfilled' => $tasksLinked,
        ]);
    }

    private function isPpmCycleClash(UniqueConstraintViolationException $e): bool
    {
        return str_contains($e->getMessage(), 'uq_work_orders_ppm_asset_cycle');
    }

    /**
     * How many full days $dueDate is behind $asOfDate (0 if due is today or in the future).
     */
    private function daysLate(Carbon|string $dueDate, Carbon $asOfDate): int
    {
        $due = Carbon::parse($dueDate)->startOfDay();
        $asOf = $asOfDate->copy()->startOfDay();

        if ($due->gte($asOf)) {
            return 0;
        }

        return (int) $due->diffInDays($asOf);
    }

    /**
     * Resolve location for work order from asset.
     * site_id is required; building_id / floor_id are optional and will be stored when present.
     *
     * @return array{site_id: int, building_id: int|null, floor_id: int|null}|null
     */
    private function resolveLocationForAsset(Asset $asset): ?array
    {
        $siteId = (int) ($asset->site_id ?? 0);
        if ($siteId <= 0) {
            return null;
        }

        // P1-34 (INT-16, owner 2026-11-30): the location of a PPM work order is the site.
        // Building and floor stay empty instead of the site's first building and floor.
        return [
            'site_id' => $siteId,
            'building_id' => null,
            'floor_id' => null,
        ];
    }

    /**
     * P1-26 (BE-05): generated orders are created by the hidden System account, never by
     * whichever user row happens to come first (which could belong to another company).
     */
    private function resolvePlanDepartment(PpmPlan $plan): ?int
    {
        if ($plan->department_id !== null) {
            return (int) $plan->department_id;
        }

        $companyId = $plan->site?->company_id;
        if ($companyId === null) {
            return null;
        }

        $departmentId = MaintenanceDepartment::id((int) $companyId);
        // Saved without touching updated_by: the generator is not an editor (P1-26).
        PpmPlan::query()->whereKey($plan->id)->update(['department_id' => $departmentId]);
        $plan->department_id = $departmentId;

        return $departmentId;
    }

    private function resolveCreatedBy(): ?int
    {
        return User::systemAccountId();
    }

    /**
     * Advance ppm_plan.next_due: roll forward by the plan frequency until the date is after $asOfDate.
     * Does NOT set last_completed.
     *
     * @param  array<string, mixed>  $context
     */
    private function advanceNextDue(PpmPlan $plan, Carbon $asOfDate, string $reason, array $context = []): void
    {
        $oldNextDue = $plan->next_due instanceof Carbon
            ? $plan->next_due->toDateString()
            : (string) $plan->next_due;

        $next = $this->rollForwardNextDue($plan, $oldNextDue, (int) $plan->frequency, $asOfDate);
        $newNextDue = $next->toDateString();

        $plan->update(['next_due' => $newNextDue]);

        $this->info(
            "Advanced next_due for plan id={$plan->id}: {$oldNextDue} → {$newNextDue} (reason={$reason})"
        );

        Log::info('ppm.generate.next_due_advanced', array_merge([
            'plan_id' => $plan->id,
            'plan_number' => $plan->plan_number,
            'old_next_due' => $oldNextDue,
            'new_next_due' => $newNextDue,
            'reason' => $reason,
            'frequency' => $plan->frequency,
            'as_of' => $asOfDate->toDateString(),
        ], $context));
    }

    /**
     * First scheduled date strictly after $asOfDate.
     *
     * P1-28 (DB-08): dates are counted from the plan's start date (months never overflow), so a
     * plan anchored on the 29th-31st doesn't drift. When the current next_due isn't on the start
     * date's schedule (renewed or edited by hand), that next_due becomes the anchor instead.
     */
    private function rollForwardNextDue(PpmPlan $plan, Carbon|string $startDue, int $frequency, Carbon $asOfDate): Carbon
    {
        $current = Carbon::parse($startDue)->startOfDay();
        $anchor = $current;

        if ($plan->start_date) {
            $start = Carbon::parse($plan->start_date)->startOfDay();
            if ($start->lte($current) && PpmSchedule::isOnSchedule($start, $frequency, $current)) {
                $anchor = $start;
            }
        }

        // Strictly after both today and the current next_due, like the old loop.
        $after = $asOfDate->copy()->startOfDay()->max($current);

        return PpmSchedule::firstAfter($anchor, $frequency, $after);
    }

    /**
     * Build pivot payload for maintenance tasks that apply to the given asset.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Checklist>  $planChecklists
     * @return array<int, array<string, mixed>>
     */
    /**
     * Same rule as AssetCategoryHierarchy::checklistAppliesToAsset, with each category's subtree
     * read once per run instead of once per asset and checklist (P1-39, PERF-03).
     */
    private function checklistAppliesToAsset($checklist, Asset $asset): bool
    {
        if ($checklist->asset_id !== null) {
            return (int) $checklist->asset_id === (int) $asset->id;
        }

        if ($checklist->category_id === null || $asset->category_id === null) {
            return false;
        }

        $categoryId = (int) $checklist->category_id;
        $this->categoryScopes[$categoryId] ??= array_flip(AssetCategoryHierarchy::categoryIdsWithDescendants($categoryId));

        return isset($this->categoryScopes[$categoryId][(int) $asset->category_id]);
    }

    private function buildMaintenanceTaskSyncDataForAsset($planChecklists, Asset $asset): array
    {
        if ($planChecklists->isEmpty()) {
            $this->warn("  → No checklists found for PPM plan. Skipping task linking for asset {$asset->id}.");

            return [];
        }

        $applicableChecklists = $planChecklists->filter(
            fn ($checklist) => $this->checklistAppliesToAsset($checklist, $asset)
        );

        if ($applicableChecklists->isEmpty()) {
            $this->warn("  → No matching checklists for asset {$asset->id}. Skipping task linking.");

            return [];
        }

        $maintenanceTaskIds = $applicableChecklists
            ->flatMap(fn ($checklist) => $checklist->maintenanceTasks->pluck('id'))
            ->unique()
            ->values()
            ->all();

        if ($maintenanceTaskIds === []) {
            $this->warn("  → No maintenance tasks found for asset {$asset->id}. Skipping task linking.");

            return [];
        }

        $syncData = [];
        foreach ($maintenanceTaskIds as $taskId) {
            $syncData[$taskId] = [
                'completed' => false,
                'completed_at' => null,
                'completed_by' => null,
                'notes' => null,
            ];
        }

        return $syncData;
    }

    /**
     * Attach only missing maintenance tasks so existing completion progress is preserved.
     */
    private function attachMissingMaintenanceTasksToWorkOrder(WorkOrder $workOrder, array $taskSyncData): int
    {
        if ($taskSyncData === []) {
            return 0;
        }

        $existingTaskIds = $workOrder->maintenanceTasks()
            ->pluck('maintenance_tasks.id')
            ->map(fn ($taskId) => (int) $taskId)
            ->all();

        $missingTaskSyncData = array_diff_key($taskSyncData, array_flip($existingTaskIds));

        if ($missingTaskSyncData === []) {
            return 0;
        }

        $workOrder->maintenanceTasks()->attach($missingTaskSyncData);

        return count($missingTaskSyncData);
    }
}
