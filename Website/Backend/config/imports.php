<?php

use App\Enums\ImportBatchType;

return [

    /*
    |--------------------------------------------------------------------------
    | Import chunk size
    |--------------------------------------------------------------------------
    |
    | Number of spreadsheet rows processed per queue job when using the batch bus.
    |
    */
    'chunk_size' => (int) env('IMPORT_CHUNK_SIZE', 25),

    /*
    |--------------------------------------------------------------------------
    | Chunk job timeout (seconds)
    |--------------------------------------------------------------------------
    |
    | Horizon / queue worker --timeout must be greater than this value
    | (e.g. worker timeout 660 when chunk_timeout is 600).
    |
    */
    'chunk_timeout' => (int) env('IMPORT_CHUNK_TIMEOUT', 600),

    /*
    |--------------------------------------------------------------------------
    | PHP memory limit for import queue jobs
    |--------------------------------------------------------------------------
    |
    | PhpSpreadsheet can exceed the default 128M when reading large workbooks.
    | Chunked ReadFilters reduce usage; this is a safety ceiling for workers.
    |
    */
    'memory_limit' => env('IMPORT_MEMORY_LIMIT', '512M'),

    /*
    |--------------------------------------------------------------------------
    | Parent dispatch job timeout (seconds)
    |--------------------------------------------------------------------------
    |
    | ProcessImportBatchJob loads the spreadsheet, plans chunks, and pushes
    | the Bus batch. Large files need more than the default 120s. Horizon /
    | worker --timeout and queue retry_after must exceed this value.
    |
    */
    'batch_dispatch_timeout' => (int) env('IMPORT_BATCH_DISPATCH_TIMEOUT', 600),

    /*
    |--------------------------------------------------------------------------
    | Per-type chunk sizes (rows per job)
    |--------------------------------------------------------------------------
    |
    | Heavy imports (many relations per row) use smaller chunks to avoid
    | TimeoutExceededException on ProcessImportChunkJob.
    | Location imports (buildings/floors/units) use larger chunks so huge
    | spreadsheets do not create thousands of queue jobs at dispatch time.
    |
    */
    'chunk_sizes' => [
        ImportBatchType::PPM_PLANS => (int) env('IMPORT_PPM_CHUNK_SIZE', 10),
        ImportBatchType::CHECKLISTS => (int) env('IMPORT_CHECKLISTS_CHUNK_SIZE', 10),
        ImportBatchType::ASSETS => (int) env('IMPORT_ASSETS_CHUNK_SIZE', 15),
        ImportBatchType::SITES => (int) env('IMPORT_SITES_CHUNK_SIZE', 15),
        ImportBatchType::INCIDENTS => (int) env('IMPORT_INCIDENTS_CHUNK_SIZE', 20),
        ImportBatchType::WORK_PERMITS => (int) env('IMPORT_WORK_PERMITS_CHUNK_SIZE', 20),
        ImportBatchType::BUILDINGS => (int) env('IMPORT_BUILDINGS_CHUNK_SIZE', 100),
        ImportBatchType::FLOORS => (int) env('IMPORT_FLOORS_CHUNK_SIZE', 100),
        ImportBatchType::UNITS => (int) env('IMPORT_UNITS_CHUNK_SIZE', 200),
    ],

    /*
    |--------------------------------------------------------------------------
    | Spreadsheet metadata per import type
    |--------------------------------------------------------------------------
    */
    'sheets' => [
        ImportBatchType::ASSETS => ['name' => 'Assets', 'start_row' => 2],
        ImportBatchType::SITES => ['name' => 'Sites', 'start_row' => 2],
        ImportBatchType::PPM_PLANS => ['name' => 'PPM Plans', 'start_row' => 2],
        ImportBatchType::INCIDENTS => ['name' => 'Incidents', 'start_row' => 2],
        ImportBatchType::CHECKLISTS => ['name' => 'Checklists', 'start_row' => 2],
        ImportBatchType::MAINTENANCE_TASKS => ['name' => 'Maintenance Tasks', 'start_row' => 2],
        ImportBatchType::WORK_PERMITS => ['name' => 'Work Permits', 'start_row' => 2],
        ImportBatchType::WORK_PERMIT_TASKS => ['name' => 'Work Permit Tasks', 'start_row' => 2],
        ImportBatchType::BUILDINGS => ['name' => 'Buildings', 'start_row' => 2],
        ImportBatchType::FLOORS => ['name' => 'Floors', 'start_row' => 2],
        ImportBatchType::UNITS => ['name' => 'Units', 'start_row' => 2],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rows of an uploaded file, read once
    |--------------------------------------------------------------------------
    |
    | An import writes the sheet's rows once to a plain file here, so each chunk reads its rows from
    | it instead of opening the whole workbook again. Files older than two days go.
    |
    */
    'row_cache_path' => env('IMPORT_ROW_CACHE_PATH', storage_path('app/import-cache')),
];
