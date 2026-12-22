<?php

namespace App\Console\Commands;

use App\Exceptions\FailedJobsSpike;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * P1-37 (plan 1.I step 7): report a spike of failed queued jobs.
 *
 * Counts the failed jobs of the last window (config queue.failed_alert) and, at or above the
 * threshold, reports a FailedJobsSpike with the count per job class. Reporting goes to the log
 * and to error tracking when it is set up. Prints only counts, never job payloads.
 */
class AlertFailedJobs extends Command
{
    protected $signature = 'queue:alert-failed-jobs';

    protected $description = 'Report an error when many queued jobs failed in the last hour';

    public function handle(): int
    {
        $threshold = max(1, (int) config('queue.failed_alert.threshold', 20));
        $minutes = max(1, (int) config('queue.failed_alert.window_minutes', 60));
        $table = (string) config('queue.failed.table', 'failed_jobs');
        $connection = config('queue.failed.database');

        $rows = DB::connection($connection)->table($table)
            ->where('failed_at', '>=', now()->subMinutes($minutes))
            ->get(['payload']);

        $count = $rows->count();
        if ($count < $threshold) {
            $this->info("{$count} failed jobs in the last {$minutes} minutes.");

            return self::SUCCESS;
        }

        $byClass = $rows
            ->map(fn ($row) => (string) (json_decode((string) $row->payload, true)['displayName'] ?? 'unknown'))
            ->countBy()
            ->sortDesc()
            ->all();

        report(new FailedJobsSpike(sprintf(
            '%d queued jobs failed in the last %d minutes (alert at %d). By job: %s',
            $count,
            $minutes,
            $threshold,
            collect($byClass)->map(fn ($n, $class) => "{$class}={$n}")->implode(', '),
        )));

        $this->error("{$count} failed jobs in the last {$minutes} minutes; reported.");

        return self::FAILURE;
    }
}
