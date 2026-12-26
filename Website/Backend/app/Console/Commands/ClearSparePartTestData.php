<?php

namespace App\Console\Commands;

use App\Models\SparePartStock;
use App\Models\SparePartSupplier;
use App\Models\Supplier;
use App\Services\Industrial\StockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** V7: remove only what spare-parts:fill-test-data made (rows marked is_test_data). */
class ClearSparePartTestData extends Command
{
    protected $signature = 'spare-parts:clear-test-data {--site= : Only this site\'s test stock (suppliers are per company and always cleared)}';

    protected $description = 'V7: remove the TEST suppliers, stock and min stock (not on production).';

    public function handle(StockService $stockService): int
    {
        if (app()->isProduction()) {
            $this->error('This removes test data. It does not run on production.');

            return self::FAILURE;
        }

        [$stocks, $links, $suppliers] = DB::transaction(function () use ($stockService) {
            $stocks = SparePartStock::query()->where('is_test_data', true)
                ->when($this->option('site'), fn ($q, $site) => $q->where('site_id', (int) $site))
                ->get()->each(fn (SparePartStock $stock) => $stockService->forgetTestStock($stock))->count();
            $links = SparePartSupplier::query()->where('is_test_data', true)->delete();
            $suppliers = Supplier::query()->where('is_test_data', true)->whereDoesntHave('partLinks')->delete();

            return [$stocks, $links, $suppliers];
        });

        $this->table(['Removed', 'Count'], [
            ['Test stock rows', $stocks],
            ['Test supplier links', $links],
            ['Test suppliers', $suppliers],
        ]);

        return self::SUCCESS;
    }
}
