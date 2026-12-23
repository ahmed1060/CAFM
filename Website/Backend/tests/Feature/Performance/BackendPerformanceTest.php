<?php

namespace Tests\Feature\Performance;

use App\Enums\ExportBatchStatus;
use App\Enums\ExportBatchType;
use App\Enums\NotificationStatusEnum;
use App\Enums\UserRoleEnum;
use App\Events\ImportBatchStatusUpdated;
use App\Models\Company;
use App\Models\ExportBatch;
use App\Models\ImportBatch;
use App\Models\Notification;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\FirebaseService;
use App\Support\TranslatableSearch;
use App\Support\WorkOrderLocationSearch;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Contracts\Broadcasting\Factory as BroadcastFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use ReflectionMethod;
use RuntimeException;
use Tests\TestCase;

/**
 * P1-39: backend performance. Each test fails on the code before P1-39.
 */
class BackendPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_hot_filter_columns_have_indexes(): void
    {
        $indexes = collect(DB::select(
            'SELECT DISTINCT TABLE_NAME AS t, INDEX_NAME AS i FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()'
        ))->map(fn ($row) => $row->t . '.' . $row->i);

        foreach ([
            'work_orders.wo_site_type_created_idx',
            'work_orders.wo_site_type_completed_idx',
            'work_orders.wo_site_status_idx',
            'work_orders.wo_assignee_status_idx',
            'notifications.notif_user_feed_idx',
            'assets.assets_site_status_idx',
            'system_logs.system_logs_created_idx',
        ] as $index) {
            $this->assertContains($index, $indexes, "Missing index {$index}.");
        }
    }

    public function test_a_list_without_a_page_returns_one_page_of_at_most_100_rows(): void
    {
        $this->signInSuperAdmin();
        Company::factory()->count(102)->create();

        $response = $this->getJson('/api/v1/companies')->assertOk();

        $this->assertCount(100, $response->json('data'));
        $this->assertSame(102, $response->json('meta.total'));

        $paged = $this->getJson('/api/v1/companies?page=2&per_page=500')->assertOk();
        $this->assertSame(100, $paged->json('meta.per_page'));
    }

    public function test_open_ppms_are_always_paged(): void
    {
        $this->signInSuperAdmin();

        $this->getJson('/api/v1/open-ppms')->assertOk()->assertJsonStructure(['data', 'meta' => ['total', 'per_page']]);
    }

    public function test_a_global_notification_of_another_user_is_not_in_my_feed(): void
    {
        $me = $this->signInSuperAdmin();
        $someoneElse = User::factory()->create();
        Notification::query()->create([
            'user_id' => $someoneElse->id,
            'title' => 'Not mine',
            'content' => 'Not mine',
            'status' => NotificationStatusEnum::VISIBLE,
            'is_global' => true,
        ]);
        Notification::query()->create([
            'user_id' => $me->id,
            'title' => 'Mine',
            'content' => 'Mine',
            'status' => NotificationStatusEnum::VISIBLE,
        ]);

        $feed = $this->getJson('/api/v1/notifications')->assertOk();
        $this->assertSame(['Mine'], collect($feed->json('data'))->pluck('title.en')->all());
        $this->getJson('/api/v1/notifications/unread-count')->assertOk()->assertJsonPath('unread_notifications_count', 1);

        $this->putJson('/api/v1/notifications/mark')->assertOk();
        $this->assertNotNull(Notification::query()->where('user_id', $me->id)->value('read_at'));
        $this->assertNull(Notification::query()->where('user_id', $someoneElse->id)->value('read_at'));
    }

    public function test_system_log_dates_are_validated(): void
    {
        $this->signInSuperAdmin();

        $this->getJson('/api/v1/system-logs?start_date=not-a-date')->assertUnprocessable()->assertJsonValidationErrors('start_date');
        $this->getJson('/api/v1/system-logs?start_date=2026-01-01&end_date=2026-01-31')->assertOk();
    }

    public function test_a_custom_date_range_is_capped_at_24_months(): void
    {
        $this->signInSuperAdmin();

        $this->getJson('/api/v1/reports/analytics?start_date=2024-01-01&end_date=2026-06-30')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_range');
        $this->getJson('/api/v1/reports/analytics?start_date=2025-01-01&end_date=2026-06-30')
            ->assertOk();
    }

    public function test_analytics_are_cached_for_the_same_user_and_filters(): void
    {
        $this->signInSuperAdmin();
        Cache::flush();

        $this->getJson('/api/v1/reports/analytics')->assertOk()->assertJsonPath('kpis.total_requests', 0);
        WorkOrder::factory()->create();

        $this->getJson('/api/v1/reports/analytics')->assertOk()->assertJsonPath('kpis.total_requests', 0);

        Cache::flush();
        $this->getJson('/api/v1/reports/analytics')->assertOk()->assertJsonPath('kpis.total_requests', 1);
    }

    public function test_the_firebase_access_token_is_reused_from_the_cache(): void
    {
        Cache::put(FirebaseService::ACCESS_TOKEN_CACHE_KEY, 'cached-token', 60);

        $method = new ReflectionMethod(FirebaseService::class, 'getAccessToken');

        $this->assertSame('cached-token', $method->invoke(null));
    }

    public function test_an_invalid_argument_error_does_not_delete_the_device_token(): void
    {
        $this->assertFalse(FirebaseService::isStaleTokenError(['error' => ['status' => 'INVALID_ARGUMENT']]));
        $this->assertTrue(FirebaseService::isStaleTokenError(['error' => ['status' => 'NOT_FOUND']]));
        $this->assertTrue(FirebaseService::isStaleTokenError(['error' => ['details' => [
            ['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => 'UNREGISTERED'],
        ]]]));
    }

    public function test_an_import_keeps_going_when_the_progress_broadcast_fails(): void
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

        ImportBatchStatusUpdated::broadcastSafely(new ImportBatch());

        $this->assertTrue(true, 'The failed broadcast did not stop the caller.');
    }

    public function test_search_on_a_plain_column_skips_the_json_lookups(): void
    {
        $plain = Site::query();
        TranslatableSearch::apply($plain, ['site_code'], 'abc');
        $this->assertStringNotContainsString('JSON_EXTRACT', $plain->toSql());

        $translated = Site::query();
        TranslatableSearch::apply($translated, ['name'], 'abc');
        $this->assertStringContainsString('JSON_EXTRACT', $translated->toSql());
    }

    public function test_a_one_letter_location_search_adds_no_filter(): void
    {
        $query = WorkOrder::query();
        $before = $query->toSql();

        WorkOrderLocationSearch::apply($query, 'a');

        $this->assertSame($before, $query->toSql());
    }

    public function test_lazy_loading_is_caught_outside_production(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());
    }

    public function test_a_list_export_can_be_queued_and_downloaded(): void
    {
        $this->signInSuperAdmin();
        $company = Company::factory()->create();

        $response = $this->getJson('/api/v1/companies/export?async=1')->assertStatus(202);

        $batch = ExportBatch::query()->where('uuid', $response->json('export_batch.uuid'))->firstOrFail();
        $this->assertSame(ExportBatchType::COMPANIES, $batch->type);
        $this->assertSame(ExportBatchStatus::COMPLETED, $batch->fresh()->status);
        $this->assertSame(1, $batch->fresh()->rows_written);

        $download = $this->get('/api/v1/exports/' . $batch->uuid . '/download')->assertOk();
        $rows = IOFactory::load($download->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray();

        try {
            $this->assertContains($company->name, array_merge(...$rows));
        } finally {
            @unlink($batch->fresh()->stored_path);
        }
    }

    public function test_the_dead_redis_keys_cache_layer_is_gone(): void
    {
        $source = file_get_contents(app_path('Repositories/BaseRepository.php'));

        $this->assertStringNotContainsString('Redis::keys', $source);
        $this->assertStringNotContainsString('Redis::', $source);
    }

    private function signInSuperAdmin(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($user);

        return $user;
    }
}
