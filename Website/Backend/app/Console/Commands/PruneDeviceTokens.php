<?php

namespace App\Console\Commands;

use App\Services\DeviceTokenService;
use Illuminate\Console\Command;

/**
 * Removes push device tokens that have not been used for a while (API-18, P1-21).
 * The app registers its token at sign-in and whenever Firebase gives it a new one,
 * so a token left unused this long belongs to a device that is gone or reinstalled.
 */
class PruneDeviceTokens extends Command
{
    protected $signature = 'device-tokens:prune {--days=' . DeviceTokenService::STALE_AFTER_DAYS . ' : Remove tokens unused for this many days}';

    protected $description = 'Remove push device tokens that have not been used recently';

    public function handle(DeviceTokenService $deviceTokens): int
    {
        $days = (int) $this->option('days');
        if ($days < 1) {
            $this->error('--days must be at least 1.');

            return self::FAILURE;
        }

        $removed = $deviceTokens->pruneStale($days);
        $this->info("Removed {$removed} device token(s).");

        return self::SUCCESS;
    }
}
