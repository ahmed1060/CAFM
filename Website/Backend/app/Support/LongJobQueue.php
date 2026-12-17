<?php

namespace App\Support;

/**
 * P1-37 (PERF-12, plan 1.I step 7): where long jobs (exports and imports) run.
 *
 * They go to the "exports" queue, which Horizon's supervisor-exports works on alone, so an
 * hour-long site export or an import chunk storm never delays notifications. With the redis
 * driver they use the redis-exports connection (retry_after above the 3600 s timeout); with any
 * other driver (sync in tests, database) they stay on the default connection.
 */
final class LongJobQueue
{
    public static function queue(): string
    {
        return (string) config('queue.long_jobs.queue', 'exports');
    }

    public static function connection(): string
    {
        $default = (string) config('queue.default');
        $driver = config("queue.connections.{$default}.driver");

        if ($driver === 'redis') {
            return (string) config('queue.long_jobs.redis_connection', 'redis-exports');
        }

        return $default;
    }
}
