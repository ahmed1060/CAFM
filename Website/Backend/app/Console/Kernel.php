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
        // V7 / CAFM Industrial (S4): machine-schedule plans, per machine
        $schedule->command('ppm:generate-running-hours')->dailyAt('01:15');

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
