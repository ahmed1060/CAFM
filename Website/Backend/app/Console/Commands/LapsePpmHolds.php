<?php

namespace App\Console\Commands;

use App\Services\PpmHoldService;
use Illuminate\Console\Command;

/**
 * CC-23: a PPM hold stops the time only up to its expected end. This lets the time run again
 * for holds whose expected end passed, and tells the technician and the supervisors.
 */
class LapsePpmHolds extends Command
{
    protected $signature = 'ppm-holds:lapse';

    protected $description = 'Let the time run again on PPM holds whose expected end passed';

    public function handle(PpmHoldService $holds): int
    {
        $count = $holds->lapseDue();
        $this->info("PPM holds whose time passed: {$count}");

        return self::SUCCESS;
    }
}
