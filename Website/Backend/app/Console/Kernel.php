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
    protected function schedule(Schedule $schedule): void
    {

        $schedule->command('ppm:generate-work-orders')->dailyAt('01:00');

        // P1-14: remove API tokens that expired more than a day ago.
        $schedule->command('sanctum:prune-expired --hours=24')->dailyAt('02:00');
        // P1-21 (API-18): remove push device tokens unused for 60 days.
        $schedule->command('device-tokens:prune')->dailyAt('02:15');

        // P1-35 (FRM-19): alert once when a work order misses its response or resolution time.
        $schedule->command('sla:alert-breaches')->everyFiveMinutes()->withoutOverlapping();

        $schedule->job(new SendDailySummaryNotifications())->dailyAt('08:00');
        $schedule->job(new SendWeeklyReportNotifications())->weeklyOn(1, '09:00'); // Monday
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
