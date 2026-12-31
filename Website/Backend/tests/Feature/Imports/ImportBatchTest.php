<?php

namespace Tests\Feature\Imports;

use App\Enums\CompanyTypeEnum;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportBatchType;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Events\ImportBatchStatusUpdated;
use App\Jobs\ProcessImportBatchJob;
use App\Models\Company;
use App\Models\ImportBatch;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ImportBatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_checklist_import_returns_202_and_dispatches_job(): void
    {
        Queue::fake();

        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($user);
        $company = Company::query()->create(['name' => 'Company', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create(['company_id' => $company->id, 'name' => ['en' => 'Site', 'ar' => 'موقع'], 'status' => SiteStatusEnum::ACTIVE]);

        $file = UploadedFile::fake()->create('import.xlsx', 20, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $response = $this->postJson('/api/v1/checklists/import', [
            'file' => $file,
            'site_id' => $site->id,
        ]);

        $response->assertStatus(202)
            ->assertJsonPath('import_batch.type', ImportBatchType::CHECKLISTS)
            ->assertJsonPath('import_batch.status', ImportBatchStatus::PENDING)
            ->assertJsonStructure([
                'message',
                'import_batch' => ['id', 'uuid', 'type', 'status', 'original_filename', 'status_url'],
                'realtime' => ['channel', 'event', 'uuid', 'type', 'user_id'],
            ]);

        $uuid = $response->json('import_batch.uuid');
        $this->assertNotEmpty($uuid);

        $this->assertDatabaseHas('import_batches', [
            'uuid' => $uuid,
            'user_id' => $user->id,
            'type' => ImportBatchType::CHECKLISTS,
            'status' => ImportBatchStatus::PENDING,
        ]);

        Queue::assertPushed(ProcessImportBatchJob::class, function (ProcessImportBatchJob $job) use ($response) {
            return $job->importBatchId === (int) $response->json('import_batch.id');
        });

        // P1-37 (PERF-12): imports run on the exports queue, away from notifications.
        Queue::assertPushedOn('exports', ProcessImportBatchJob::class);
    }

    public function test_import_batch_show_allowed_for_owner(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($user);

        $batch = ImportBatch::query()->create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user->id,
            'type' => ImportBatchType::CHECKLISTS,
            'status' => ImportBatchStatus::COMPLETED,
            'options' => null,
            'stored_path' => null,
            'original_filename' => 'x.xlsx',
            'result' => [
                'created_count' => 0,
                'error_count' => 0,
                'created' => [],
                'errors' => [],
            ],
            'error_message' => null,
            'started_at' => now(),
            'finished_at' => now(),
        ]);

        $this->getJson('/api/v1/import-batches/' . $batch->uuid)
            ->assertOk()
            ->assertJsonPath('import_batch.uuid', $batch->uuid)
            ->assertJsonPath('import_batch.status', ImportBatchStatus::COMPLETED);
    }

    public function test_import_batch_show_forbidden_for_other_user(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create([
            'name' => 'Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'S1', 'ar' => 'S1'],
            'site_code' => 'S1',
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $owner = User::factory()->create();
        $other = User::factory()->create([
            'current_site_id' => $site->id,
        ]);
        $other->assignedSites()->syncWithoutDetaching([$site->id => [
            'is_primary' => true,
            'joined_at' => now(),
        ]]);
        $other->assignRole(UserRoleEnum::SITE_MANAGER);

        $batch = ImportBatch::query()->create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $owner->id,
            'type' => ImportBatchType::ASSETS,
            'status' => ImportBatchStatus::PENDING,
            'options' => ['site_id' => 1],
            'stored_path' => null,
            'original_filename' => null,
            'result' => null,
            'error_message' => null,
            'started_at' => null,
            'finished_at' => null,
        ]);

        Sanctum::actingAs($other);

        $this->getJson('/api/v1/import-batches/' . $batch->uuid)
            ->assertForbidden();
    }

    public function test_import_batch_status_updated_event_payload_matches_status_shape(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);

        $batch = ImportBatch::query()->create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user->id,
            'type' => ImportBatchType::CHECKLISTS,
            'status' => ImportBatchStatus::COMPLETED,
            'options' => null,
            'stored_path' => null,
            'original_filename' => 'done.xlsx',
            'result' => [
                'created_count' => 1,
                'error_count' => 0,
                'created' => [],
                'errors' => [],
            ],
            'error_message' => null,
            'started_at' => now(),
            'finished_at' => now(),
        ]);

        Event::fake([ImportBatchStatusUpdated::class]);

        event(new ImportBatchStatusUpdated($batch));

        Event::assertDispatched(ImportBatchStatusUpdated::class, function (ImportBatchStatusUpdated $e) use ($batch) {
            $this->assertSame('ImportBatchUpdated', $e->broadcastAs());
            $this->assertSame($batch->uuid, $e->broadcastWith()['import_batch']['uuid'] ?? null);
            $this->assertSame(ImportBatchType::CHECKLISTS, $e->broadcastWith()['import_batch']['type'] ?? null);

            return true;
        });
    }
}
