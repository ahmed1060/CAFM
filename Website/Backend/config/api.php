<?php

/*
| P1-37 (OPS-08, BE-17): API rate limits, read with config() so they still apply after
| `php artisan config:cache` (env() outside config/ returns null once the config is cached).
*/

return [

    'rate_limit' => [
        // Signed-in users (web dashboard and mobile app), per user per minute.
        'per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 1000),
        // Requests with no signed-in user, per IP per minute.
        'guest_per_minute' => (int) env('API_RATE_LIMIT_GUEST_PER_MINUTE', 60),
    ],

    // Comma-separated IPs with no API rate limit, for load tests only. Leave empty in production.
    'load_test_ips' => (string) env('LOAD_TEST_IPS', ''),

];
