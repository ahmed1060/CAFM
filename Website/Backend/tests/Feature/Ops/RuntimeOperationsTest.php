<?php

namespace Tests\Feature\Ops;

use App\Exceptions\FailedJobsSpike;
use App\Exceptions\Handler;
use App\Jobs\GenerateOpenPpmExportJob;
use App\Jobs\GenerateSiteFullExportJob;
use App\Jobs\ProcessImportChunkJob;
use App\Jobs\SendDailySummaryNotifications;
use App\Jobs\SendWeeklyReportNotifications;
use App\Listeners\NotificationListener;
use App\Listeners\SendCorrectiveWorkOrderCreatedNotifications;
use App\Support\LongJobQueue;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Horizon\ProvisioningPlan;
use Tests\TestCase;
use Throwable;

/**
 * P1-37 (Track A part): health check, Horizon supervisors, long-job queue, scheduler guards,
 * failed-job alert, rate limits read from config, and one CORS layer.
 */
class RuntimeOperationsTest extends TestCase
{
    use RefreshDatabase;

    // ---- /health ----

    public function test_health_answers_200_when_everything_works(): void
    {
        $response = $this->getJson('/health');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database', 'ok')
            ->assertJsonPath('checks.cache', 'ok')
            ->assertJsonPath('checks.storage', 'ok')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertNull($response->headers->get('Set-Cookie'), 'No session or cookie on the health check.');
    }

    public function test_health_answers_503_when_a_check_fails_and_shows_no_error_text(): void
    {
        config([
            'cache.stores.broken' => ['driver' => 'redis', 'connection' => 'no-such-connection'],
            'cache.default' => 'broken',
        ]);

        $response = $this->getJson('/health');

        $response->assertStatus(503)
            ->assertJsonPath('status', 'fail')
            ->assertJsonPath('checks.cache', 'fail')
            ->assertJsonPath('checks.database', 'ok');
        $this->assertStringNotContainsString('no-such-connection', $response->getContent());
    }

    public function test_health_checks_redis_when_the_queue_uses_it(): void
    {
        config([
            'queue.default' => 'redis',
            'database.redis.default' => ['host' => '127.0.0.1', 'port' => 1, 'database' => 0, 'timeout' => 0.2, 'read_timeout' => 0.2],
            'database.redis.horizon' => ['host' => '127.0.0.1', 'port' => 1, 'database' => 0, 'timeout' => 0.2, 'read_timeout' => 0.2],
        ]);

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertJsonPath('checks.redis', 'fail')
            ->assertJsonPath('checks.horizon', 'inactive');
    }

    public function test_health_needs_no_licence_key_or_sign_in(): void
    {
        $route = Route::getRoutes()->getByName('health');

        $this->assertSame('health', $route->uri());
        $this->assertSame([], $route->gatherMiddleware());
    }

    // ---- Horizon and queues ----

    public function test_horizon_runs_a_default_and_an_exports_supervisor_in_every_environment(): void
    {
        $plan = ProvisioningPlan::get('test-master');

        foreach (['production', 'local', 'staging', 'development'] as $environment) {
            $supervisors = collect(config('horizon.environments'))
                ->first(fn ($_, $name) => Str::is($name, $environment));
            $this->assertNotNull($supervisors, "No Horizon supervisors for {$environment}.");
            $this->assertSame(['supervisor-default', 'supervisor-exports'], array_keys($supervisors));
        }

        $this->assertTrue($plan->hasEnvironment('production'));

        $exports = config('horizon.defaults.supervisor-exports');
        $this->assertSame(['exports'], $exports['queue']);
        $this->assertSame('redis-exports', $exports['connection']);
        $this->assertSame(3600, $exports['timeout']);
        $this->assertSame(1, $exports['tries']);

        $default = config('horizon.defaults.supervisor-default');
        $this->assertSame(['default'], $default['queue']);
        $this->assertSame(300, $default['timeout']);
    }

    public function test_retry_after_stays_above_each_supervisors_timeout(): void
    {
        $this->assertGreaterThan(
            config('horizon.defaults.supervisor-default.timeout'),
            config('queue.connections.redis.retry_after'),
        );
        $this->assertLessThan(3600, config('queue.connections.redis.retry_after'), 'A crashed short job is retried within minutes.');
        $this->assertGreaterThan(
            config('horizon.defaults.supervisor-exports.timeout'),
            config('queue.connections.redis-exports.retry_after'),
        );
        $this->assertSame('exports', config('queue.connections.redis-exports.queue'));
    }

    public function test_long_jobs_go_to_the_exports_queue(): void
    {
        foreach ([
            new GenerateSiteFullExportJob(1),
            new GenerateOpenPpmExportJob(1),
            new ProcessImportChunkJob(1, 0, 2, 10),
        ] as $job) {
            $this->assertSame('exports', $job->queue, $job::class);
            $this->assertSame(config('queue.default'), $job->connection, $job::class);
        }

        config(['queue.default' => 'redis']);
        $this->assertSame('redis-exports', LongJobQueue::connection());
        $this->assertSame('redis-exports', (new GenerateSiteFullExportJob(1))->connection);

        config(['queue.default' => 'database']);
        $this->assertSame('database', LongJobQueue::connection());
    }

    public function test_site_export_is_queued_on_the_exports_queue(): void
    {
        Queue::fake();

        GenerateSiteFullExportJob::dispatch(1);
        GenerateOpenPpmExportJob::dispatch(1);

        Queue::assertPushedOn('exports', GenerateSiteFullExportJob::class);
        Queue::assertPushedOn('exports', GenerateOpenPpmExportJob::class);
    }

    public function test_listeners_and_summaries_say_how_often_they_may_run(): void
    {
        $this->assertSame(1, app(NotificationListener::class)->tries);
        $this->assertSame(1, (new SendCorrectiveWorkOrderCreatedNotifications())->tries);

        foreach ([new SendDailySummaryNotifications(), new SendWeeklyReportNotifications()] as $job) {
            $this->assertInstanceOf(ShouldBeUnique::class, $job);
            $this->assertSame(3, $job->tries);
            $this->assertSame(600, $job->timeout);
        }
        $this->assertNotSame((new SendDailySummaryNotifications())->uniqueId(), (new SendWeeklyReportNotifications())->uniqueId());
    }

    // ---- Scheduler ----

    public function test_every_scheduled_entry_runs_on_one_server_and_never_overlaps(): void
    {
        $events = app(Schedule::class)->events();
        $this->assertNotEmpty($events);

        foreach ($events as $event) {
            $name = (string) ($event->description ?: $event->command);
            $this->assertTrue($event->onOneServer, "{$name} is not limited to one server.");
            if (! str_contains($name, 'horizon:snapshot')) {
                $this->assertTrue($event->withoutOverlapping, "{$name} may overlap itself.");
            }
        }

        $commands = collect($events)->map(fn ($e) => (string) $e->command)->implode("\n");
        $this->assertStringContainsString('horizon:snapshot', $commands);
        $this->assertStringContainsString('queue:alert-failed-jobs', $commands);
        $this->assertStringContainsString('queue:prune-failed', $commands);
    }

    // ---- Failed-job alert ----

    public function test_a_spike_of_failed_jobs_is_reported(): void
    {
        config(['queue.failed_alert.threshold' => 3]);
        $reported = $this->captureReports();

        $this->insertFailedJobs(3, now()->subMinutes(5), 'App\\Jobs\\RecordSystemLogJob');
        $this->insertFailedJobs(5, now()->subHours(3), 'App\\Jobs\\RecordSystemLogJob');

        $this->artisan('queue:alert-failed-jobs')->assertExitCode(1);

        $this->assertCount(1, $reported->items);
        $this->assertInstanceOf(FailedJobsSpike::class, $reported->items[0]);
        $this->assertStringContainsString('3 queued jobs failed', $reported->items[0]->getMessage());
        $this->assertStringContainsString('App\\Jobs\\RecordSystemLogJob=3', $reported->items[0]->getMessage());
    }

    public function test_a_few_failed_jobs_are_not_reported(): void
    {
        config(['queue.failed_alert.threshold' => 3]);
        $reported = $this->captureReports();
        $this->insertFailedJobs(2, now()->subMinutes(5), 'App\\Jobs\\RecordSystemLogJob');

        $this->artisan('queue:alert-failed-jobs')->assertExitCode(0);

        $this->assertSame([], $reported->items);
    }

    // ---- Configuration ----

    public function test_api_rate_limits_come_from_config(): void
    {
        config(['api.rate_limit.guest_per_minute' => 2]);

        $this->postJson('/api/v1/auth/reset-password', [])->assertUnprocessable();
        $this->postJson('/api/v1/auth/reset-password', [])->assertUnprocessable();
        $this->postJson('/api/v1/auth/reset-password', [])->assertStatus(429);
    }

    public function test_no_env_calls_outside_config(): void
    {
        $offenders = [];
        foreach (['app', 'routes'] as $dir) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dir)));
            foreach ($files as $file) {
                if ($file->isFile() && $file->getExtension() === 'php'
                    && preg_match('/(?<![\w>:])env\(/', (string) file_get_contents($file->getPathname()))) {
                    $offenders[] = $file->getPathname();
                }
            }
        }

        $this->assertSame([], $offenders, 'env() is ignored once the config is cached.');
    }

    public function test_tmp_disk_is_private_with_no_url(): void
    {
        $this->assertSame('private', config('filesystems.disks.tmp.visibility'));
        $this->assertArrayNotHasKey('url', config('filesystems.disks.tmp'));
    }

    public function test_one_cors_layer_answers_a_preflight_from_the_web_app(): void
    {
        config(['cors.allowed_origins' => ['https://app.example.test']]);

        $response = $this->withHeaders([
            'Origin' => 'https://app.example.test',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'authorization, x-license-key',
        ])->options('/api/v1/auth/login');

        $response->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'https://app.example.test')
            ->assertHeader('Access-Control-Max-Age', '86400');
        $this->assertStringContainsStringIgnoringCase('x-license-key', (string) $response->headers->get('Access-Control-Allow-Headers'));

        $this->withHeaders(['Origin' => 'https://app.example.test'])
            ->postJson('/api/v1/auth/reset-password', [])
            ->assertHeader('Access-Control-Expose-Headers', 'Content-Disposition, Content-Type, X-Export-Filename, X-Export-Row-Count, X-Export-Sheet-Count');

        $this->assertNotContains(\App\Http\Middleware\Cors::class, app(\App\Http\Kernel::class)->getMiddlewareGroups()['api']);
    }

    private function insertFailedJobs(int $count, \DateTimeInterface $at, string $class): void
    {
        for ($i = 0; $i < $count; $i++) {
            DB::table('failed_jobs')->insert([
                'uuid' => (string) Str::uuid(),
                'connection' => 'redis',
                'queue' => 'default',
                'payload' => json_encode(['displayName' => $class]),
                'exception' => 'RuntimeException: test',
                'failed_at' => $at,
            ]);
        }
    }

    private function captureReports(): object
    {
        $box = new class () {
            /** @var list<Throwable> */
            public array $items = [];
        };

        $this->app->instance(ExceptionHandler::class, new class ($this->app, $box) extends Handler {
            public function __construct($app, private object $box)
            {
                parent::__construct($app);
            }

            public function report(Throwable $e): void
            {
                $this->box->items[] = $e;
            }
        });

        return $box;
    }
}
