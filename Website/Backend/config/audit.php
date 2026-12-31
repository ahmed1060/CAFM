<?php

return [
    /*
    | Months that lines of the audit log stay in the system (decision A3). Older ones move to files in
    | the folder below on the first day of each month. Nothing deletes those files.
    */
    'keep_months' => (int) env('AUDIT_KEEP_MONTHS', 12),

    'archive_path' => env('AUDIT_ARCHIVE_PATH', storage_path('app/audit-archive')),
];
