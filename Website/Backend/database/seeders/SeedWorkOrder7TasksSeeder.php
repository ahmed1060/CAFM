<?php

namespace Database\Seeders;

use App\Enums\ServiceTypeEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Checklist;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;

class SeedWorkOrder7TasksSeeder extends DemoSeeder
{
    /**
     * Seed maintenance tasks for work order ID 7.
     * Creates work order 7 if it doesn't exist (PPM type).
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $workOrder = WorkOrder::find(7);

        // Create work order 7 if it doesn't exist
        if (! $workOrder) {
            $site = Site::first();
            if (! $site) {
                $this->command->warn('No sites found. Please run SiteSeeder first.');

                return;
            }

            // Find PPM plan that has checklists
            $ppmPlan = PpmPlan::whereHas('checklists')->first();
            if (! $ppmPlan) {
                $ppmPlan = PpmPlan::first();
                if (! $ppmPlan) {
                    $this->command->warn('No PPM plans found. Please run PpmPlanSeeder first.');

                    return;
                }
                $this->command->warn("PPM plan {$ppmPlan->plan_number} found but has no checklists. Will try to link tasks anyway.");
            }

            $user = $this->technician();
            if (! $user) {
                $this->command->warn('No technician found. Please run UserSeeder first.');

                return;
            }

            // Create work order 7 manually with ID = 7
            $workOrder = WorkOrder::create([
                'id' => 7,
                'wo_number' => 'WO-2026-007',
                'work_order_type' => WorkOrderTypeEnum::PPM,
                'ppm_plan_id' => $ppmPlan->id,
                'ppm_due_date' => now()->toDateString(),
                'site_id' => $site->id,
                'service_type' => ServiceTypeEnum::MAINTENANCE,
                'priority' => WorkOrderPriorityEnum::MEDIUM,
                'status' => WorkOrderStatusEnum::IN_PROGRESS,
                'description' => 'PPM Maintenance Work Order - Seeded for testing',
                'created_by' => $user->id,
                'reported_by' => $user->id,
                'assigned_to' => $user->id,
            ]);

            $this->command->info('Created work order 7 (PPM type)');
        }

        // Get PPM plan for this work order
        if (! $workOrder->ppm_plan_id) {
            $this->command->warn('Work order 7 does not have a PPM plan. Cannot link maintenance tasks.');

            return;
        }

        $ppmPlan = PpmPlan::find($workOrder->ppm_plan_id);
        if (! $ppmPlan) {
            $this->command->warn("PPM plan {$workOrder->ppm_plan_id} not found for work order 7.");

            return;
        }

        // Get all checklists for this PPM plan
        $checklists = $ppmPlan->checklists()->get();

        if ($checklists->isEmpty()) {
            $this->command->warn("No checklists found for PPM plan {$ppmPlan->plan_number}. Creating sample checklist...");

            // Create a sample checklist for this PPM plan
            $checklist = Checklist::create([
                'site_id' => $ppmPlan->site_id,
                'category_id' => \App\Models\AssetCategory::first()?->id,
                'name' => ['en' => 'Monthly Maintenance Checklist', 'ar' => 'قائمة الصيانة الشهرية'],
                'frequency' => 1,
            ]);

            $ppmPlan->checklists()->attach($checklist->id);
            $this->command->info("Created checklist: {$checklist->getTranslation('name', 'en')}");

            // Create sample maintenance tasks for this checklist
            $maintenanceTaskSeeder = new MaintenanceTaskSeeder();
            $maintenanceTaskSeeder->setCommand($this->command);
            $maintenanceTaskSeeder->run();

            // Reload checklists
            $checklists = $ppmPlan->checklists()->get();
        }

        // Get all maintenance tasks from these checklists
        $maintenanceTaskIds = MaintenanceTask::whereIn('checklist_id', $checklists->pluck('id'))
            ->pluck('id')
            ->toArray();

        if (empty($maintenanceTaskIds)) {
            $this->command->warn("No maintenance tasks found for PPM plan {$ppmPlan->plan_number}.");

            return;
        }

        $technician = $this->technician();

        // Link all tasks to work order 7
        $syncData = [];
        foreach ($maintenanceTaskIds as $taskId) {
            $syncData[$taskId] = [
                'completed' => false,
                'completed_at' => null,
                'completed_by' => null,
                'notes' => null,
            ];
        }

        // Sync tasks (attach without detaching existing)
        $workOrder->maintenanceTasks()->syncWithoutDetaching($syncData);
        $totalLinked = count($maintenanceTaskIds);

        // Complete some tasks (50% completion rate) for demonstration
        $completedCount = (int) (count($maintenanceTaskIds) * 0.5);
        $completedTaskIds = array_slice($maintenanceTaskIds, 0, $completedCount);

        if (! empty($completedTaskIds) && $technician) {
            $completedSyncData = [];
            foreach ($completedTaskIds as $taskId) {
                $completedSyncData[$taskId] = [
                    'completed' => true,
                    'completed_at' => now()->subHours(rand(1, 24)),
                    'completed_by' => $technician->id,
                    'notes' => $this->getRandomNote(),
                ];
            }

            $workOrder->maintenanceTasks()->syncWithoutDetaching($completedSyncData);
        }

        $this->command->info("✅ Linked {$totalLinked} tasks to work order 7 ({$completedCount} completed)");
        $this->command->info("Work order: {$workOrder->wo_number}");
        $this->command->info("PPM Plan: {$ppmPlan->plan_number}");
    }

    private function technician(): ?User
    {
        return User::query()->whereHas('roles', fn ($q) => $q->where('name', UserRoleEnum::TECHNICIAN))->first();
    }

    /**
     * Get a random note for completed tasks.
     */
    private function getRandomNote(): string
    {
        $notes = [
            'Task completed successfully',
            'All checks passed',
            'No issues found',
            'Completed as per checklist',
            'System functioning normally',
            'Inspection completed, all good',
            'Task verified and completed',
            'No maintenance required',
        ];

        return $notes[array_rand($notes)];
    }
}
