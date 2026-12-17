<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application. Just store away!
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Import pending files disk
    |--------------------------------------------------------------------------
    |
    | Queued import uploads are stored here; the queue worker must use the same
    | disk (e.g. "s3" if the worker runs on another server than the web tier).
    |
    */

    'imports_pending_disk' => env('IMPORT_PENDING_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many filesystem "disks" as you wish, and you
    | may even configure multiple disks of the same driver. Defaults have
    | been set up for each driver as an example of the required values.
    |
    | Supported Drivers: "local", "ftp", "sftp"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        // P1-37 (OPS-14): uploads waiting to be attached. Private and with no URL: nothing ever
        // linked to it (its old /storage URL pointed at a folder it does not live in).
        'tmp' => [
            'driver' => 'local',
            'root' => storage_path('app/tmp'),
            'visibility' => 'private',
            'throw' => false,
        ],

        // Asset, incident and work-order attachments (P1-13). Not under the
        // web root: files are served only through short-lived signed links.
        'private' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'visibility' => 'private',
            'throw' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Signed media links
    |--------------------------------------------------------------------------
    |
    | Minutes a link to a private attachment stays valid. Links are issued
    | only inside responses the user is already allowed to read.
    |
    */

    'signed_url_minutes' => (int) env('MEDIA_SIGNED_URL_MINUTES', 30),

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
