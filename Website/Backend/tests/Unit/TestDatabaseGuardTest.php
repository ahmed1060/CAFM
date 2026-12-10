<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class TestDatabaseGuardTest extends TestCase
{
    #[DataProvider('unsafeDatabaseOverrides')]
    public function test_an_unsafe_database_name_is_rejected_before_migrations(array $overrides): void
    {
        $process = new Process(
            [PHP_BINARY, 'vendor/bin/phpunit', '--do-not-cache-result', 'tests/Fixtures/RefreshDatabaseProbeTest.php'],
            dirname(__DIR__, 2),
            $overrides + [
                'APP_CONFIG_CACHE' => 'bootstrap/cache/test-database-guard-probe.php',
                'DATABASE_URL' => '',
                'DB_CONNECTION' => 'mysql',
                'DB_HOST' => '127.0.0.1',
                'DB_PORT' => '1',
                'DB_SOCKET' => '',
            ],
        );
        $process->run();

        $output = $process->getOutput().$process->getErrorOutput();
        $this->assertNotSame(0, $process->getExitCode(), $output);
        $this->assertStringContainsString('Backend tests require a database name ending in _test.', $output);
        $this->assertStringNotContainsString('SQLSTATE', $output);
    }

    public static function unsafeDatabaseOverrides(): array
    {
        return [
            'database environment variable' => [['DB_DATABASE' => 'tameer']],
            'connection URL' => [['DATABASE_URL' => 'mysql://127.0.0.1:1/tameer']],
        ];
    }
}
