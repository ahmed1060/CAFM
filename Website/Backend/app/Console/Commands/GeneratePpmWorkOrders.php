<?php

namespace App\Console\Commands;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Floor;
use App\Models\PpmPlan;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\AssetCategoryHierarchy;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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

    public function handle(): int
    {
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
                ->whereNotNull('next_due')
                ->where('next_due', '<=', $todayString)
                ->orderBy('id');

            $this->info("Looking for PPM plans with next_due <= {$todayString} (max_backlog_days={$maxBacklogDays})");
            $plansCount = $query->count();
            $this->info("Found {$plansCount} PPM plan(s) due today or earlier");

            $createdPlans = 0;
            $skippedPlans = 0;
            $backlogSkippedPlans = 0;
            $createdWorkOrders = 0;

            $query->chunkById($chunkSize, function ($plans) use (
                &$createdPlans,
                &$skippedPlans,
                &$backlogSkippedPlans,
                &$createdWorkOrders,
                $today,
                $maxBacklogDays
            ) {
                foreach ($plans as $plan) {
                    $assetsCount = $plan->assets()->count();
                    $this->info("Processing PPM plan ID={$plan->id}, next_due={$plan->next_due}, assets={$assetsCount}");

                    $result = $this->processPlan($plan, $createdWorkOrders, $today, $maxBacklogDays);

                    if ($result === 'created') {
                        $createdPlans++;
                    } elseif ($result === 'backlog_skipped') {
                        $backlogSkippedPlans++;
                        $skippedPlans++;
                    } else {
                        $skippedPlans++;
                    }
                }
            });

            $this->info(
                "Done. Plans: {$createdPlans} created WOs, {$skippedPlans} skipped"
                ." ({$backlogSkippedPlans} backlog), total work orders created: {$createdWorkOrders}."
            );

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    /**
     * Process a single PPM plan: create WO for each asset if not exists (idempotent), then always advance next_due.
     *
     * @param  int  $createdWorkOrdersCount  Reference to count total work orders created
     * @return string 'created'|'skipped'|'backlog_skipped'
     */
    private function processPlan(PpmPlan $plan, int &$createdWorkOrdersCount, Carbon $asOfDate, int $maxBacklogDays): string
    {
        $dueDate = $plan->next_due instanceof Carbon
            ? $plan->next_due->toDateString()
            : (string) $plan->next_due;

        $assets = $plan->assets()->get();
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
            $this->warn('No user for created_by. Ensure users exist. Advancing next_due only.');
            $this->advanceNextDue($plan, $asOfDate, 'no_created_by_user');

            return 'skipped';
        }

        $planChecklists = $plan->checklists()
            ->with('maintenanceTasks:id,checklist_id')
            ->get();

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

        foreach ($assets as $asset) {
            try {
                $maintenanceTaskSyncData = $this->buildMaintenanceTaskSyncDataForAsset($planChecklists, $asset);

                $existingWo = WorkOrder::where('ppm_plan_id', $plan->id)
                    ->where('asset_id', $asset->id)
                    ->where('ppm_due_date', $dueDate)
                    ->first();

                if ($existingWo) {
                    $tasksLinked = $this->attachMissingMaintenanceTasksToWorkOrder($existingWo, $maintenanceTaskSyncData);
                    if ($tasksLinked > 0) {
                        $this->info("  → Backfilled {$tasksLinked} maintenance task(s) to existing work order {$existingWo->id}");
                    }

                    $this->warn("Work order already exists: WO ID={$existingWo->id}, Plan={$plan->id}, Asset={$asset->id}, Due={$dueDate}");
                    $skippedCount++;

                    continue;
                }

                $location = $this->resolveLocationForAsset($asset);
                if (! $location) {
                    $this->warn("Asset id={$asset->id} has no site_id. Skipped.");
                    $skippedCount++;

                    continue;
                }

                $description = "PPM: {$plan->plan_number} – {$planName} (due {$dueDate})";

                $data = [
                    'ppm_plan_id' => $plan->id,
                    'ppm_due_date' => $dueDate,
                    'work_order_type' => WorkOrderTypeEnum::PPM,
                    'site_id' => $location['site_id'],
                    'building_id' => $location['building_id'],
                    'floor_id' => $location['floor_id'],
                    'service_type' => ServiceTypeEnum::MAINTENANCE,
                    'maintenance_category' => null,
                    'priority' => WorkOrderPriorityEnum::MEDIUM,
                    'description' => $description,
                    'status' => \App\Enums\WorkOrderStatusEnum::SUBMITTED,
                    'created_by' => $createdBy,
                    'reported_by' => null,
                    'assigned_to' => null,
                    'asset_id' => $asset->id,
                    'wo_number' => WorkOrder::generateNextWoNumber(),
                    'target_response_at' => null,
                    'target_resolution_at' => $targetResolutionAt,
                    'assignment_expires_at' => $assignmentExpiresAt,
                ];

                try {
                    // P1-25 (BE-04): the work order and its checklist tasks are saved together, so a
                    // failed task link never leaves a PPM order with no checklist.
                    [$workOrder, $tasksLinked] = DB::transaction(function () use ($data, $maintenanceTaskSyncData) {
                        $workOrder = WorkOrder::create($data);

                        return [$workOrder, $this->attachMissingMaintenanceTasksToWorkOrder($workOrder, $maintenanceTaskSyncData)];
                    });
                    $createdCount++;
                    $createdWorkOrdersCount++;
                    $this->info("Created work order for PPM plan {$plan->id}, asset {$asset->id}");

                    if ($tasksLinked > 0) {
                        $this->info("  → Linked {$tasksLinked} maintenance task(s) to work order {$workOrder->id}");
                    }
                } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                    $existingWo = WorkOrder::where('ppm_plan_id', $plan->id)
                        ->where('asset_id', $asset->id)
                        ->where('ppm_due_date', $dueDate)
                        ->first();

                    if ($existingWo) {
                        $tasksLinked = $this->attachMissingMaintenanceTasksToWorkOrder($existingWo, $maintenanceTaskSyncData);
                        if ($tasksLinked > 0) {
                            $this->info("  → Backfilled {$tasksLinked} maintenance task(s) after duplicate detection for work order {$existingWo->id}");
                        }
                    }

                    $skippedCount++;
                    $this->warn("Duplicate work order skipped for PPM plan {$plan->id}, asset {$asset->id}");
                }
            } catch (Throwable $e) {
                $errorCount++;
                $skippedCount++;
                $this->error("Asset id={$asset->id} failed for plan id={$plan->id}: {$e->getMessage()}");
                Log::error('ppm.generate.asset_failed', [
                    'plan_id' => $plan->id,
                    'asset_id' => $asset->id,
                    'due_date' => $dueDate,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        // Always advance after processing this due cycle (even with partial skips/errors).
        $this->advanceNextDue($plan, $asOfDate, 'processed', [
            'assets_count' => $assetsCount,
            'created_count' => $createdCount,
            'skipped_count' => $skippedCount,
            'error_count' => $errorCount,
            'days_late' => $daysLate,
        ]);

        return $createdCount > 0 ? 'created' : 'skipped';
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

        // Assets don't store building/floor in this system. Derive them from the site when possible.
        // If a site has multiple buildings/floors, we choose the first. If none exist, keep null.
        $buildingId = (int) (Building::query()->where('site_id', $siteId)->orderBy('id')->value('id') ?? 0);
        $floorId = $buildingId > 0
            ? (int) (Floor::query()->where('building_id', $buildingId)->orderBy('id')->value('id') ?? 0)
            : 0;

        return [
            'site_id' => $siteId,
            'building_id' => $buildingId > 0 ? $buildingId : null,
            'floor_id' => $floorId > 0 ? $floorId : null,
        ];
    }

    private function resolveCreatedBy(): ?int
    {
        return User::query()->value('id');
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

        $next = $this->rollForwardNextDue($oldNextDue, (int) $plan->frequency, $asOfDate);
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
     * From the current schedule anchor, add frequency steps while the anchor is on or before $asOfDate,
     * then stop on the first date strictly after $asOfDate (next maintenance window).
     */
    private function rollForwardNextDue(Carbon|string $startDue, int $frequency, Carbon $asOfDate): Carbon
    {
        $cursor = Carbon::parse($startDue)->startOfDay();
        $asOf = $asOfDate->copy()->startOfDay();
        $maxSteps = 10000;
        $steps = 0;

        while ($cursor <= $asOf && $steps < $maxSteps) {
            $cursor = $this->addFrequencyInterval($cursor, $frequency);
            $steps++;
        }

        if ($steps >= $maxSteps) {
            $this->error("rollForwardNextDue: exceeded max steps for plan frequency={$frequency}. Check data.");
        }

        return $cursor;
    }

    private function addFrequencyInterval(Carbon $date, int $frequency): Carbon
    {
        return match ($frequency) {
            FrequencyEnum::DAILY => $date->copy()->addDay(),
            FrequencyEnum::WEEKLY => $date->copy()->addWeek(),
            FrequencyEnum::MONTHLY => $date->copy()->addMonth(),
            FrequencyEnum::QUARTERLY => $date->copy()->addMonths(3),
            FrequencyEnum::YEARLY => $date->copy()->addYear(),
            default => $date->copy()->addMonth(),
        };
    }

    /**
     * Build pivot payload for maintenance tasks that apply to the given asset.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Checklist>  $planChecklists
     * @return array<int, array<string, mixed>>
     */
    private function buildMaintenanceTaskSyncDataForAsset($planChecklists, Asset $asset): array
    {
        if ($planChecklists->isEmpty()) {
            $this->warn("  → No checklists found for PPM plan. Skipping task linking for asset {$asset->id}.");

            return [];
        }

        $applicableChecklists = $planChecklists->filter(
            fn ($checklist) => AssetCategoryHierarchy::checklistAppliesToAsset($checklist, $asset)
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
