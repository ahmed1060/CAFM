<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;
use Tests\Concerns\ChecksAuditLog;

abstract class TestCase extends BaseTestCase
{
    use ChecksAuditLog;
    use CreatesApplication;

    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        // Laravel refreshes the application before RefreshDatabase can run migrate:fresh.
        $connection = $this->app['db']->connection();
        $message = 'Backend tests require a database name ending in _test.';

        if (! str_ends_with((string) $connection->getDatabaseName(), '_test')) {
            throw new RuntimeException($message);
        }

        $selectedDatabase = $connection->getPdo()->query('SELECT DATABASE()')->fetchColumn();

        if (! str_ends_with((string) $selectedDatabase, '_test')) {
            throw new RuntimeException($message);
        }

        $this->watchWrites();
    }
}
