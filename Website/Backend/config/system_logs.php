<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Synchronous persistence
    |--------------------------------------------------------------------------
    |
    | When true, system log rows are written in the same PHP process (slower but
    | easier to debug). When false, rows are inserted via the queue (default).
    |
    */

    'sync' => env('SYSTEM_LOG_SYNC', false),

];
