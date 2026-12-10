<?php

namespace Database\Seeders;

use App\Enums\WorkOrderTypeEnum;
use App\Models\Checklist;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\User;
use App\Models\WorkOrder;

class WorkOrderMaintenanceTaskSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     * Links PPM work orders to their maintenance tasks from checklists.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        // Get PPM work orders (work_order_type = PPM)
        $ppmWorkOrders = WorkOrder::where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id')
            ->get();

        if ($ppmWorkOrders->isEmpty()) {
            $this->command->warn('No PPM work orders found. Please run PpmPlanSeeder, ChecklistSeeder, MaintenanceTaskSeeder, and generate PPM work orders first.');

            return;
        }

        $users = User::all();
        if ($users->isEmpty()) {
            $this->command->warn('No users found. Please run UserSeeder first.');

            return;
        }

        $technician = $users->where('id', '>', 0)->first();
        $totalLinked = 0;
        $totalCompleted = 0;

        foreach ($ppmWorkOrders as $workOrder) {
            $ppmPlan = PpmPlan::find($workOrder->ppm_plan_id);

            if (! $ppmPlan) {
                $this->command->warn("PPM plan {$workOrder->ppm_plan_id} not found for work order {$workOrder->id}. Skipping.");

                continue;
            }

            // Get all checklists for this PPM plan via pivot
            $checklists = $ppmPlan->checklists()->get();

            if ($checklists->isEmpty()) {
                $this->command->warn("No checklists found for PPM plan {$ppmPlan->plan_number}. Skipping work order {$workOrder->id}.");

                continue;
            }

            // Get all maintenance tasks from these checklists
            $maintenanceTaskIds = MaintenanceTask::whereIn('checklist_id', $checklists->pluck('id'))
                ->pluck('id')
                ->toArray();

            if (empty($maintenanceTaskIds)) {
                $this->command->warn("No maintenance tasks found for PPM plan {$ppmPlan->plan_number}. Skipping work order {$workOrder->id}.");

                continue;
            }

            // Link all tasks to the work order (initially uncompleted)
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
            $totalLinked += count($maintenanceTaskIds);

            // Randomly complete some tasks (30-70% completion rate) for demonstration
            $completedCount = (int) (count($maintenanceTaskIds) * (rand(30, 70) / 100));
            $completedTaskIds = array_slice($maintenanceTaskIds, 0, $completedCount);

            if (! empty($completedTaskIds)) {
                $completedSyncData = [];
                foreach ($completedTaskIds as $taskId) {
                    $completedSyncData[$taskId] = [
                        'completed' => true,
                        'completed_at' => now()->subHours(rand(1, 48)),
                        'completed_by' => $technician->id,
                        'notes' => $this->getRandomNote(),
                    ];
                }

                $workOrder->maintenanceTasks()->syncWithoutDetaching($completedSyncData);
                $totalCompleted += count($completedTaskIds);
            }

            $this->command->info("Linked {$totalLinked} tasks to work order {$workOrder->wo_number} ({$completedCount} completed)");
        }

        $this->command->info('');
        $this->command->info("=== Work Order Maintenance Tasks Seeder Summary ===");
        $this->command->info("Total work orders processed: {$ppmWorkOrders->count()}");
        $this->command->info("Total tasks linked: {$totalLinked}");
        $this->command->info("Total tasks completed: {$totalCompleted}");
        $this->command->info('Work order maintenance tasks seeded successfully!');
    }

    /**
     * Seed maintenance tasks for a specific work order (work_order_id = 7).
     */
    public function seedForWorkOrder7(): void
    {
        $workOrder = WorkOrder::find(7);

        if (! $workOrder) {
            $this->command->warn('Work order with ID 7 not found.');

            return;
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

        // Get all checklists for this PPM plan via pivot
        $checklists = $ppmPlan->checklists()->get();

        if ($checklists->isEmpty()) {
            $this->command->warn("No checklists found for PPM plan {$ppmPlan->plan_number}.");

            return;
        }

        // Get all maintenance tasks from these checklists
        $maintenanceTaskIds = MaintenanceTask::whereIn('checklist_id', $checklists->pluck('id'))
            ->pluck('id')
            ->toArray();

        if (empty($maintenanceTaskIds)) {
            $this->command->warn("No maintenance tasks found for PPM plan {$ppmPlan->plan_number}.");

            return;
        }

        // Get a technician user
        $users = User::all();
        $technician = $users->where('id', '>', 0)->first();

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

        $this->command->info("Linked {$totalLinked} tasks to work order 7 ({$completedCount} completed)");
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
