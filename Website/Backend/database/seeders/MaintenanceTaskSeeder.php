<?php

namespace Database\Seeders;

use App\Models\Checklist;
use App\Models\MaintenanceTask;

class MaintenanceTaskSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $checklists = Checklist::all();

        if ($checklists->isEmpty()) {
            $this->command->warn('No checklists found. Please run ChecklistSeeder first.');

            return;
        }

        foreach ($checklists as $index => $checklist) {
            $checklistName = $checklist->getTranslation('name', 'en');

            // Create tasks based on checklist type
            if (stripos($checklistName, 'HVAC') !== false || stripos($checklistName, 'Cooling') !== false) {
                $this->createHvacTasks($checklist);
            } elseif (stripos($checklistName, 'Pump') !== false || stripos($checklistName, 'Generator') !== false) {
                $this->createPumpTasks($checklist);
            } elseif (stripos($checklistName, 'Elevator') !== false || stripos($checklistName, 'Fire Pump') !== false) {
                $this->createElevatorTasks($checklist);
            } else {
                // Generic tasks
                $this->createGenericTasks($checklist);
            }
        }

        $this->command->info('Sample maintenance tasks created successfully!');
    }

    /**
     * Create HVAC-specific maintenance tasks.
     */
    private function createHvacTasks(Checklist $checklist): void
    {
        $tasks = [
            [
                'name' => ['en' => 'Visual Inspection', 'ar' => 'الفحص البصري'],
                'description' => 'Check for any visible damage, leaks, or unusual wear on external components',
                'required' => true,
                'order' => 1,
            ],
            [
                'name' => ['en' => 'Filter Inspection', 'ar' => 'فحص الفلتر'],
                'description' => 'Remove and inspect air filters. Replace if dirty or damaged',
                'required' => true,
                'order' => 2,
            ],
            [
                'name' => ['en' => 'Thermostat Check', 'ar' => 'فحص الترموستات'],
                'description' => 'Verify thermostat is responding correctly and displaying accurate temperature',
                'required' => true,
                'order' => 3,
            ],
            [
                'name' => ['en' => 'Condenser Unit Check', 'ar' => 'فحص وحدة التكثيف'],
                'description' => 'Inspect condenser coils for debris and clean if necessary',
                'required' => true,
                'order' => 4,
            ],
            [
                'name' => ['en' => 'Refrigerant Level Check', 'ar' => 'فحص مستوى المبرد'],
                'description' => 'Check refrigerant levels and pressure',
                'required' => false,
                'order' => 5,
            ],
            [
                'name' => ['en' => 'Electrical Connections', 'ar' => 'الوصلات الكهربائية'],
                'description' => 'Inspect and tighten electrical connections',
                'required' => true,
                'order' => 6,
            ],
            [
                'name' => ['en' => 'Drain Line Inspection', 'ar' => 'فحص خط الصرف'],
                'description' => 'Check drain lines for clogs and ensure proper drainage',
                'required' => true,
                'order' => 7,
            ],
            [
                'name' => ['en' => 'System Performance Test', 'ar' => 'اختبار أداء النظام'],
                'description' => 'Run system and verify cooling/heating performance',
                'required' => true,
                'order' => 8,
            ],
        ];

        foreach ($tasks as $task) {
            MaintenanceTask::create([
                'checklist_id' => $checklist->id,
                ...$task,
            ]);
        }
    }

    /**
     * Create pump-specific maintenance tasks.
     */
    private function createPumpTasks(Checklist $checklist): void
    {
        $tasks = [
            [
                'name' => ['en' => 'Visual Inspection', 'ar' => 'الفحص البصري'],
                'description' => 'Check for leaks, corrosion, and unusual noises',
                'required' => true,
                'order' => 1,
            ],
            [
                'name' => ['en' => 'Pressure Check', 'ar' => 'فحص الضغط'],
                'description' => 'Verify pump pressure readings are within normal range',
                'required' => true,
                'order' => 2,
            ],
            [
                'name' => ['en' => 'Motor Inspection', 'ar' => 'فحص المحرك'],
                'description' => 'Check motor temperature and vibration levels',
                'required' => true,
                'order' => 3,
            ],
            [
                'name' => ['en' => 'Seal Inspection', 'ar' => 'فحص الختم'],
                'description' => 'Inspect pump seals for wear or damage',
                'required' => true,
                'order' => 4,
            ],
            [
                'name' => ['en' => 'Lubrication Check', 'ar' => 'فحص التزييت'],
                'description' => 'Check and add lubrication if needed',
                'required' => false,
                'order' => 5,
            ],
            [
                'name' => ['en' => 'Electrical Connections', 'ar' => 'الوصلات الكهربائية'],
                'description' => 'Inspect electrical connections and wiring',
                'required' => true,
                'order' => 6,
            ],
        ];

        foreach ($tasks as $task) {
            MaintenanceTask::create([
                'checklist_id' => $checklist->id,
                ...$task,
            ]);
        }
    }

    /**
     * Create elevator-specific maintenance tasks.
     */
    private function createElevatorTasks(Checklist $checklist): void
    {
        $tasks = [
            [
                'name' => ['en' => 'Car Inspection', 'ar' => 'فحص الكابينة'],
                'description' => 'Inspect elevator car for damage and proper operation',
                'required' => true,
                'order' => 1,
            ],
            [
                'name' => ['en' => 'Door Mechanism Check', 'ar' => 'فحص آلية الباب'],
                'description' => 'Test door opening and closing mechanisms',
                'required' => true,
                'order' => 2,
            ],
            [
                'name' => ['en' => 'Safety Systems Test', 'ar' => 'اختبار أنظمة السلامة'],
                'description' => 'Test emergency stop and safety systems',
                'required' => true,
                'order' => 3,
            ],
            [
                'name' => ['en' => 'Hoistway Inspection', 'ar' => 'فحص حجرة الرفع'],
                'description' => 'Inspect hoistway for obstructions and proper lighting',
                'required' => true,
                'order' => 4,
            ],
            [
                'name' => ['en' => 'Control Panel Check', 'ar' => 'فحص لوحة التحكم'],
                'description' => 'Inspect control panel and buttons functionality',
                'required' => true,
                'order' => 5,
            ],
            [
                'name' => ['en' => 'Cable Inspection', 'ar' => 'فحص الكابلات'],
                'description' => 'Inspect elevator cables for wear or damage',
                'required' => true,
                'order' => 6,
            ],
            [
                'name' => ['en' => 'Leveling Test', 'ar' => 'اختبار التسوية'],
                'description' => 'Test elevator leveling accuracy at each floor',
                'required' => true,
                'order' => 7,
            ],
        ];

        foreach ($tasks as $task) {
            MaintenanceTask::create([
                'checklist_id' => $checklist->id,
                ...$task,
            ]);
        }
    }

    /**
     * Create generic maintenance tasks.
     */
    private function createGenericTasks(Checklist $checklist): void
    {
        $tasks = [
            [
                'name' => ['en' => 'Visual Inspection', 'ar' => 'الفحص البصري'],
                'description' => 'Perform general visual inspection',
                'required' => true,
                'order' => 1,
            ],
            [
                'name' => ['en' => 'Functionality Test', 'ar' => 'اختبار الوظائف'],
                'description' => 'Test basic functionality',
                'required' => true,
                'order' => 2,
            ],
            [
                'name' => ['en' => 'Safety Check', 'ar' => 'فحص السلامة'],
                'description' => 'Verify safety systems are operational',
                'required' => true,
                'order' => 3,
            ],
        ];

        foreach ($tasks as $task) {
            MaintenanceTask::create([
                'checklist_id' => $checklist->id,
                ...$task,
            ]);
        }
    }
}
