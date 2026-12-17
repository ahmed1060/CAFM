<?php

namespace Tests\Feature\Exports;

use App\Enums\ExportBatchStatus;
use App\Enums\ExportBatchType;
use App\Enums\UserRoleEnum;
use App\Events\ExportBatchStatusUpdated;
use App\Models\Company;
use App\Models\ExportBatch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Contracts\Broadcasting\Factory as BroadcastFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

/**
 * PERF-FE-06: an export's status and progress go to the web over Reverb, so it can stop asking
 * every 2 seconds.
 */
class ExportProgressBroadcastTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_status_or_progress_change_is_broadcast(): void
    {
        Event::fake([ExportBatchStatusUpdated::class]);
        $batch = $this->batch();

        $batch->update(['status' => ExportBatchStatus::PROCESSING]);
        $batch->forceFill(['options' => ['progress' => ['percent' => 40]], 'rows_written' => 12])->save();

        Event::assertDispatchedTimes(ExportBatchStatusUpdated::class, 2);
        Event::assertDispatched(
            ExportBatchStatusUpdated::class,
            fn (ExportBatchStatusUpdated $event) => $event->batch->is($batch)
        );
    }

    public function test_a_change_to_anything_else_is_not_broadcast(): void
    {
        Event::fake([ExportBatchStatusUpdated::class]);
        $batch = $this->batch();

        $batch->update(['error_message' => 'note']);

        Event::assertNotDispatched(ExportBatchStatusUpdated::class);
    }

    public function test_the_event_goes_on_the_exports_own_channel_with_the_status_payload(): void
    {
        $batch = $this->batch();
        $batch->forceFill([
            'status' => ExportBatchStatus::PROCESSING,
            'options' => ['progress' => ['percent' => 40]],
        ])->saveQuietly();

        $event = new ExportBatchStatusUpdated($batch);

        $this->assertSame(['private-export-batches.'.$batch->uuid], array_map('strval', $event->broadcastOn()));
        $this->assertSame('ExportBatchUpdated', $event->broadcastAs());
        $this->assertSame($batch->uuid, $event->broadcastWith()['export_batch']['uuid']);
        $this->assertSame('processing', $event->broadcastWith()['export_batch']['status']);
        $this->assertSame(40, $event->broadcastWith()['export_batch']['progress']['percent']);
    }

    public function test_a_queued_export_broadcasts_while_it_runs_and_when_it_is_done(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($user);
        Company::factory()->create();
        config(['broadcasting.default' => 'null']);
        // The status as it was when each event was sent (the job keeps changing the same model).
        $statuses = [];
        Event::listen(ExportBatchStatusUpdated::class, function (ExportBatchStatusUpdated $event) use (&$statuses): void {
            $statuses[] = $event->broadcastWith()['export_batch']['status'];
        });

        $uuid = $this->getJson('/api/v1/companies/export?async=1')->assertStatus(202)->json('export_batch.uuid');
        $batch = ExportBatch::query()->where('uuid', $uuid)->firstOrFail();

        $this->assertContains(ExportBatchStatus::PROCESSING, $statuses);
        $this->assertContains(ExportBatchStatus::COMPLETED, $statuses);

        @unlink($batch->fresh()->stored_path);
    }

    public function test_an_export_keeps_going_when_the_broadcast_fails(): void
    {
        $this->app->instance(BroadcastFactory::class, new class () implements BroadcastFactory {
            public function connection($name = null)
            {
                throw new RuntimeException('Reverb is down');
            }

            public function event($event = null)
            {
                throw new RuntimeException('Reverb is down');
            }
        });
        $batch = $this->batch();

        $batch->update(['status' => ExportBatchStatus::PROCESSING]);

        $this->assertSame(ExportBatchStatus::PROCESSING, $batch->fresh()->status);
    }

    private function batch(): ExportBatch
    {
        return ExportBatch::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => User::factory()->create()->id,
            'type' => ExportBatchType::COMPANIES,
            'status' => ExportBatchStatus::PENDING,
            'options' => [],
        ]);
    }
}
