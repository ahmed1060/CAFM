<?php

namespace App\Console;

use App\Jobs\SendDailySummaryNotifications;
use App\Jobs\SendWeeklyReportNotifications;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    /**
     * P1-37 (BE-13): every entry runs on one server only and never overlaps itself, so a second
     * scheduler host or a slow run cannot send anything twice. onOneServer() needs a shared
     * cache that supports locks (redis or database).
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('ppm:generate-work-orders')->dailyAt('01:00')
            ->onOneServer()->withoutOverlapping();

        // CC-53: after the night's PPM orders; catches what changed without the observer.
        $schedule->command('assets:refresh-maintenance-state')->dailyAt('01:30')
            ->onOneServer()->withoutOverlapping();

        // P1-14: remove API tokens that expired more than a day ago.
        $schedule->command('sanctum:prune-expired --hours=24')->dailyAt('02:00')
            ->onOneServer()->withoutOverlapping();
        // P1-21 (API-18): remove push device tokens unused for 60 days.
        $schedule->command('device-tokens:prune')->dailyAt('02:15')
            ->onOneServer()->withoutOverlapping();

        // P1-35 (FRM-19): alert once when a work order misses its response or resolution time.
        $schedule->command('sla:alert-breaches')->everyFiveMinutes()
            ->onOneServer()->withoutOverlapping();

        // CC-23: PPM holds whose expected end passed count time again.
        $schedule->command('ppm-holds:lapse')->everyFiveMinutes()
            ->onOneServer()->withoutOverlapping();

        $schedule->job(new SendDailySummaryNotifications())->dailyAt('08:00')
            ->onOneServer()->withoutOverlapping();
        $schedule->job(new SendWeeklyReportNotifications())->weeklyOn(1, '09:00') // Monday
            ->onOneServer()->withoutOverlapping();

        // P1-37 (plan 1.I step 7): Horizon's metrics, failed-job alert and clean-up.
        $schedule->command('horizon:snapshot')->everyFiveMinutes()->onOneServer();
        $schedule->command('queue:alert-failed-jobs')->hourly()
            ->onOneServer()->withoutOverlapping();
        $schedule->command('queue:prune-failed', ['--hours' => (int) config('queue.failed_alert.prune_hours', 720)])
            ->dailyAt('03:00')->onOneServer()->withoutOverlapping();
        $schedule->command('queue:prune-batches', ['--hours' => 48, '--unfinished' => 72])
            ->dailyAt('03:10')->onOneServer()->withoutOverlapping();

        // Step 5.3 (A3): lines of the audit log older than a year move to a file kept for good.
        $schedule->command('system-logs:archive')->monthlyOn(1, '03:30')
            ->onOneServer()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
