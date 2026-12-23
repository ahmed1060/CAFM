<?php

namespace Tests\Feature\TrackB;

use Tests\TestCase;

/**
 * P1-37 (OPS-09, BE-23): logs rotate daily instead of one ever-growing file, and error tracking
 * is installed but sends nothing until a DSN is set, and never personal data by default.
 */
class LoggingAndErrorTrackingTest extends TestCase
{
    private function loggingConfig(array $env): array
    {
        $saved = [];
        foreach ($env as $key => $value) {
            $saved[$key] = getenv($key);
            putenv($value === null ? $key : "$key=$value");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        try {
            return require base_path('config/logging.php');
        } finally {
            foreach ($saved as $key => $value) {
                putenv($value === false ? $key : "$key=$value");
                unset($_ENV[$key], $_SERVER[$key]);
            }
        }
    }

    public function test_the_default_stack_writes_daily_files_kept_for_14_days(): void
    {
        $config = $this->loggingConfig(['LOG_STACK' => null, 'LOG_DAILY_DAYS' => null]);

        $this->assertSame(['daily'], $config['channels']['stack']['channels']);
        $this->assertSame('daily', $config['channels']['daily']['driver']);
        $this->assertSame(14, $config['channels']['daily']['days']);
    }

    public function test_the_stack_and_the_days_kept_come_from_the_environment(): void
    {
        $config = $this->loggingConfig(['LOG_STACK' => 'daily,stderr', 'LOG_DAILY_DAYS' => '30']);

        $this->assertSame(['daily', 'stderr'], $config['channels']['stack']['channels']);
        $this->assertSame(30, $config['channels']['daily']['days']);
    }

    public function test_error_tracking_is_off_without_a_dsn_and_sends_no_personal_data(): void
    {
        config(['sentry.dsn' => null]);

        $this->assertTrue($this->app->bound('sentry'));
        $this->assertNull(app('sentry')->getClient()?->getOptions()->getDsn());
        $this->assertFalse((bool) config('sentry.send_default_pii'));
        $this->assertNull(config('sentry.traces_sample_rate'));
        $this->assertFalse((bool) config('sentry.breadcrumbs.sql_bindings'));
    }

    public function test_env_example_lists_the_new_settings(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        foreach (['LOG_STACK=', 'LOG_DAILY_DAYS=', 'SENTRY_LARAVEL_DSN=', 'SENTRY_ENVIRONMENT='] as $key) {
            $this->assertStringContainsString($key, $example);
        }
    }
}
