<?php

namespace Tests\Feature\Imports;

use App\Enums\FrequencyEnum;
use App\Enums\ImportBatchType;
use App\Enums\UserRoleEnum;
use App\Imports\MaintenanceTaskTemplateImport;
use App\Models\Checklist;
use App\Models\ChecklistTaskGroup;
use App\Models\ImportBatch;
use App\Models\MaintenanceTask;
use App\Models\User;
use App\Services\ImportBatchRunner;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MaintenanceTaskTemplateImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_extracts_checklist_id_from_dropdown_label(): void
    {
        $checklist = Checklist::query()->create([
            'name' => ['en' => 'External drainage', 'ar' => 'صرف خارجي'],
            'frequency' => FrequencyEnum::QUARTERLY,
        ]);

        $label = $checklist->id.' - External drainage | صرف خارجي | Asset: DRAINAGE-GARDENIASI-2026-0001 - Building-1 | عمارة-1';

        $path = $this->buildSpreadsheet([
            [
                $label,
                'Maintain and Clean Inspection Chambers',
                'صيانة وتنظيف غرف التفتيش',
                null,
                1,
                1,
            ],
            [
                $label,
                'Maintain and Clean Floor Gullies',
                'صيانة وتنظيف مصارف الأرضيات',
                null,
                1,
                2,
            ],
        ]);

        try {
            $result = app(MaintenanceTaskTemplateImport::class)->import($path);

            $this->assertSame([], $result['errors'], json_encode($result['errors']));
            $this->assertCount(2, $result['created']);

            $tasks = MaintenanceTask::query()->orderBy('order')->get();
            $this->assertCount(2, $tasks);
            $this->assertSame($checklist->id, $tasks[0]->checklist_id);
            $this->assertSame($checklist->id, $tasks[1]->checklist_id);
            $this->assertSame('Maintain and Clean Inspection Chambers', $tasks[0]->getTranslation('name', 'en'));
            $this->assertSame('Maintain and Clean Floor Gullies', $tasks[1]->getTranslation('name', 'en'));
        } finally {
            @unlink($path);
        }
    }

    public function test_import_reads_headerless_sheet_starting_at_row_one(): void
    {
        $checklist = Checklist::query()->create([
            'name' => ['en' => 'External drainage', 'ar' => 'صرف خارجي'],
            'frequency' => FrequencyEnum::QUARTERLY,
        ]);

        $label = $checklist->id.' - External drainage | صرف خارجي';

        $path = $this->buildSpreadsheet([
            [
                $label,
                'Maintain and Clean Inspection Chambers',
                'صيانة وتنظيف غرف التفتيش',
                null,
                1,
                1,
            ],
        ], withHeader: false);

        try {
            $result = app(MaintenanceTaskTemplateImport::class)->import($path);

            $this->assertSame([], $result['errors'], json_encode($result['errors']));
            $this->assertCount(1, $result['created']);
            $this->assertDatabaseHas('maintenance_tasks', [
                'checklist_id' => $checklist->id,
            ]);
        } finally {
            @unlink($path);
        }
    }

    public function test_import_can_use_an_existing_group_without_permission_to_create_one(): void
    {
        $checklist = Checklist::query()->create([
            'name' => ['en' => 'Test checklist', 'ar' => 'Test checklist'],
            'frequency' => FrequencyEnum::QUARTERLY,
        ]);
        $group = ChecklistTaskGroup::query()->create([
            'name' => ['en' => 'Existing group', 'ar' => 'Existing group'],
            'order' => 1,
        ]);
        $path = $this->buildSpreadsheet([
            [$checklist->id, 'Test task', 'Test task', null, 1, 1, 'Existing group'],
            [$checklist->id, 'Other task', 'Other task', null, 1, 2, 'Missing group'],
        ]);

        try {
            $result = app(MaintenanceTaskTemplateImport::class)->import($path);

            $this->assertCount(1, $result['created']);
            $this->assertSame([3], array_column($result['errors'], 'row'));
            $this->assertDatabaseCount('checklist_task_groups', 1);
            $this->assertDatabaseHas('maintenance_tasks', ['checklist_id' => $checklist->id, 'task_group_id' => $group->id]);
        } finally {
            @unlink($path);
        }
    }

    public function test_import_creates_task_group_from_group_dropdown_label(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $actor = User::factory()->create();
        $actor->assignRole(UserRoleEnum::SUPER_ADMIN);
        $batch = new ImportBatch(['user_id' => $actor->id, 'type' => ImportBatchType::MAINTENANCE_TASKS]);
        $checklist = Checklist::query()->create([
            'name' => ['en' => 'External drainage', 'ar' => 'صرف خارجي'],
            'frequency' => FrequencyEnum::QUARTERLY,
        ]);

        $path = $this->buildSpreadsheet([
            [
                $checklist->id,
                'Inspect chambers',
                'فحص الغرف',
                null,
                1,
                1,
                'Safety | سلامة',
            ],
            [
                $checklist->id,
                'Clean gullies',
                'تنظيف المصارف',
                null,
                1,
                2,
                'Safety | سلامة',
            ],
        ]);

        try {
            $result = app(ImportBatchRunner::class)->runBatchChunk($batch, $path, 2, 3);

            $this->assertSame([], $result['errors'], json_encode($result['errors']));
            $this->assertCount(2, $result['created']);

            $groups = ChecklistTaskGroup::query()->where('name->en', 'Safety')->get();
            $this->assertCount(1, $groups);
            $this->assertSame('Safety', $groups[0]->getTranslation('name', 'en'));
            $this->assertSame('سلامة', $groups[0]->getTranslation('name', 'ar'));

            $tasks = MaintenanceTask::query()->where('checklist_id', $checklist->id)->get();
            $this->assertCount(2, $tasks);
            $this->assertTrue($tasks->every(fn ($t) => (int) $t->task_group_id === (int) $groups[0]->id));
        } finally {
            @unlink($path);
        }
    }

    public function test_worker_requires_permission_to_process_a_maintenance_task_batch(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $actor = User::factory()->create();
        $actor->assignRole(UserRoleEnum::TECHNICIAN);
        $batch = new ImportBatch(['user_id' => $actor->id, 'type' => ImportBatchType::MAINTENANCE_TASKS]);
        $path = $this->buildSpreadsheet([]);

        try {
            $this->expectException(AuthorizationException::class);
            app(ImportBatchRunner::class)->runBatchChunk($batch, $path, 2, 2);
        } finally {
            @unlink($path);
        }
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function buildSpreadsheet(array $rows, bool $withHeader = true): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Maintenance Tasks');

        $rowNumber = 1;
        if ($withHeader) {
            $sheet->fromArray([
                'Checklist * (select from dropdown)',
                'Name (EN) *',
                'Name (AR) *',
                'Description',
                'Required (0=No, 1=Yes)',
                'Order (optional, integer)',
                'Group (optional - select from dropdown)',
            ], null, 'A1');
            $rowNumber = 2;
        }

        foreach ($rows as $row) {
            $sheet->fromArray($row, null, 'A'.$rowNumber);
            $rowNumber++;
        }

        $path = storage_path('app/temp/maintenance_task_import_test_'.uniqid().'.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
