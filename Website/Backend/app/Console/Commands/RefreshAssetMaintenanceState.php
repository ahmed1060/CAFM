<?php

namespace App\Console\Commands;

use App\Enums\AssetStatusEnum;
use App\Models\Asset;
use App\Services\AssetMaintenanceState;
use Illuminate\Console\Command;

/**
 * CC-53: every asset's status and maintenance dates from its work orders. It runs every night, for
 * records that were there before the observer or were changed without it. Safe to run again.
 */
class RefreshAssetMaintenanceState extends Command
{
    protected $signature = 'assets:refresh-maintenance-state {--site= : Only the assets of this site id}';

    protected $description = 'Work out every asset\'s status and maintenance dates from its work orders';

    public function handle(AssetMaintenanceState $state): int
    {
        $query = Asset::query()
            ->where(function ($q) {
                $q->whereHas('workOrders')->orWhere('status', AssetStatusEnum::UNDER_MAINTENANCE);
            })
            ->when($this->option('site'), fn ($q, $site) => $q->where('site_id', (int) $site));

        $count = 0;
        $query->select('id')->chunkById(500, function ($assets) use ($state, &$count) {
            foreach ($assets as $asset) {
                $state->refresh((int) $asset->id);
                $count++;
            }
        });

        $this->info("Assets checked: {$count}");

        return self::SUCCESS;
    }
}
