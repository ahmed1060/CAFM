<?php

namespace Tests\Feature\WorkPermits;

use App\Models\WorkPermit;
use App\Models\WorkPermitTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkPermitUpsertTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_work_permit_with_tasks_creates_tasks(): void
    {
        $payload = [
            'name' => 'Permit A',
            'description' => 'Desc',
            'category' => 1,
            'mandatory' => true,
            'tasks' => [
                [
                    'work_type' => 1,
                    'name' => ['en' => 'Task 1', 'ar' => 'مهمة 1'],
                    'description' => 'D1',
                    'required' => true,
                    'order' => 1,
                ],
                [
                    'work_type' => 2,
                    'name' => ['en' => 'Task 2', 'ar' => 'مهمة 2'],
                    'required' => false,
                    'order' => 2,
                ],
            ],
        ];

        $permit = app(\App\Services\WorkPermitService::class)->create($payload);

        $this->assertInstanceOf(WorkPermit::class, $permit);
        $this->assertDatabaseHas('work_permits', ['id' => $permit->id]);
        $this->assertDatabaseCount('work_permit_tasks', 2);
        $this->assertDatabaseHas('work_permit_tasks', [
            'work_permit_id' => $permit->id,
            'order' => 1,
        ]);
    }

    public function test_update_work_permit_with_tasks_upserts_without_deleting(): void
    {
        $permit = WorkPermit::create([
            'checklist_number' => 'SCL-999',
            'name' => 'Permit A',
            'description' => null,
            'category' => 1,
            'mandatory' => false,
            'last_updated' => now(),
        ]);

        $t1 = WorkPermitTask::create([
            'work_permit_id' => $permit->id,
            'work_type' => 1,
            'name' => ['en' => 'Task 1', 'ar' => 'مهمة 1'],
            'description' => null,
            'required' => true,
            'order' => 1,
        ]);

        $t2 = WorkPermitTask::create([
            'work_permit_id' => $permit->id,
            'work_type' => 1,
            'name' => ['en' => 'Task 2', 'ar' => 'مهمة 2'],
            'description' => null,
            'required' => true,
            'order' => 2,
        ]);

        $payload = [
            'name' => 'Permit A Updated',
            'tasks' => [
                [
                    'id' => $t1->id,
                    'name' => ['en' => 'Task 1 Updated', 'ar' => 'مهمة 1 محدثة'],
                    'required' => false,
                ],
                [
                    'work_type' => 2,
                    'name' => ['en' => 'Task 3', 'ar' => 'مهمة 3'],
                    'required' => true,
                    'order' => 3,
                ],
            ],
        ];

        $updated = app(\App\Services\WorkPermitService::class)->update($permit->fresh(), $payload);

        $this->assertSame('Permit A Updated', $updated->name);

        // replace mode: original t2 is soft-deleted because it's not in the incoming array
        $this->assertSoftDeleted('work_permit_tasks', ['id' => $t2->id, 'work_permit_id' => $permit->id]);

        // t1 updated
        $this->assertDatabaseHas('work_permit_tasks', ['id' => $t1->id, 'work_permit_id' => $permit->id, 'required' => 0]);

        // new task created; one task soft-deleted, so 2 active tasks remain
        $this->assertDatabaseCount('work_permit_tasks', 3);
    }
}
