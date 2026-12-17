<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Queue Connection Name
    |--------------------------------------------------------------------------
    |
    | Laravel's queue API supports an assortment of back-ends via a single
    | API, giving you convenient access to each back-end using the same
    | syntax for every one. Here you may define a default connection.
    |
    */

    'default' => env('QUEUE_CONNECTION', 'sync'),

    /*
    |--------------------------------------------------------------------------
    | Import jobs: run synchronously in the web request
    |--------------------------------------------------------------------------
    |
    | When true, import batches are processed in the same PHP process as the
    | upload (same OS user as PHP-FPM/Apache). Use this when queue workers run
    | as a different user and cannot read files under storage/app (typical
    | permission / umask issue on shared hosting and misaligned systemd users).
    |
    */

    'import_sync' => env('IMPORT_QUEUE_SYNC', false),

    /*
    |--------------------------------------------------------------------------
    | Long jobs (P1-37)
    |--------------------------------------------------------------------------
    |
    | Exports and imports go to the "exports" queue. With the redis driver they
    | use the "redis-exports" connection (its own retry_after); with any other
    | driver (sync in tests, database) they stay on the default connection.
    |
    */

    'long_jobs' => [
        'queue' => 'exports',
        'redis_connection' => 'redis-exports',
    ],

    /*
    |--------------------------------------------------------------------------
    | Failed-job alert (P1-37)
    |--------------------------------------------------------------------------
    |
    | queue:alert-failed-jobs reports an error (to the log and error tracking)
    | when at least this many jobs failed in the last hour. Failed jobs older
    | than prune_hours are removed every day.
    |
    */

    'failed_alert' => [
        'threshold' => 20,
        'window_minutes' => 60,
        'prune_hours' => 24 * 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Connections
    |--------------------------------------------------------------------------
    |
    | Here you may configure the connection information for each server that
    | is used by your application. A default configuration has been added
    | for each back-end shipped with Laravel. You are free to add more.
    |
    | Drivers: "sync", "database", "beanstalkd", "sqs", "redis", "null"
    |
    */

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'table' => 'jobs',
            'queue' => 'default',
            // Must exceed longest job timeout (site full export = 3600s).
            'retry_after' => 3700,
            'after_commit' => false,
        ],

        'beanstalkd' => [
            'driver' => 'beanstalkd',
            'host' => 'localhost',
            'queue' => 'default',
            'retry_after' => 660,
            'block_for' => 0,
            'after_commit' => false,
        ],

        'sqs' => [
            'driver' => 'sqs',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
            'queue' => env('SQS_QUEUE', 'default'),
            'suffix' => env('SQS_SUFFIX'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'after_commit' => false,
        ],

        // P1-37 (PERF-12): short jobs (notifications, system log, summaries). Horizon's
        // supervisor-default stops a job after 300 s, so a crashed job is picked up again
        // after 330 s instead of an hour.
        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => 330,
            'block_for' => null,
            'after_commit' => false,
        ],

        // P1-37 (PERF-12, plan 1.I step 7): long jobs (site and open-PPM exports, imports) on
        // their own queue and connection, so they never hold up the short ones. Horizon's
        // supervisor-exports stops a job after 3600 s; retry_after stays above that.
        'redis-exports' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => 'exports',
            'retry_after' => 3700,
            'block_for' => null,
            'after_commit' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Job Batching
    |--------------------------------------------------------------------------
    |
    | The following options configure the database and table that store job
    | batching information. These options can be updated to any database
    | connection and table which has been defined by your application.
    |
    */

    'batching' => [
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'job_batches',
    ],

    /*
    |--------------------------------------------------------------------------
    | Failed Queue Jobs
    |--------------------------------------------------------------------------
    |
    | These options configure the behavior of failed queue job logging so you
    | can control which database and table are used to store the jobs that
    | have failed. You may change them to any database / table you wish.
    |
    */

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'failed_jobs',
    ],

];
