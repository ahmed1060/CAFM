<?php

namespace App\Console\Commands;

use App\Services\Industrial\RunningHoursSchedule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * V7 / CAFM Industrial, S4: the daily run of machine-schedule PPM plans (running hours, calendar or
 * whichever first, per machine). Readings create due work orders at once; this run catches the
 * calendar limits and starts newly added machines. Classic plans stay with ppm:generate-work-orders.
 */
class GenerateRunningHoursPpm extends Command
{
    protected $signature = 'ppm:generate-running-hours';

    protected $description = 'Create the PPM work orders of machine-schedule plans that are due (per machine).';

    public function handle(RunningHoursSchedule $schedule): int
    {
        $lock = Cache::lock('ppm_generate_running_hours', 300);
        if (! $lock->get()) {
            $this->warn('Another instance is already running. Exit.');

            return self::FAILURE;
        }

        try {
            $result = $schedule->generateDue();
            $this->info("Checked {$result['checked']} machine(s) on plans; created {$result['created']} work order(s).");

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
