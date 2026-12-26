<?php

namespace App\Console\Commands;

use App\Enums\AssetDomainEnum;
use App\Models\Site;
use App\Models\SparePart;
use App\Models\SparePartStock;
use App\Models\SparePartSupplier;
use App\Services\Industrial\SparePartCatalogService;
use App\Services\Industrial\StockService;
use Illuminate\Console\Command;

/**
 * V7 (owner, Dec 23): test suppliers, stock and min stock on the parts already loaded, until the
 * client's own data comes. Every row it makes is marked is_test_data, and it never changes a value
 * that is not test data. spare-parts:clear-test-data takes it all away again.
 *
 * About 1 part in 5 is left unknown (no stock), 1 in 10 is below its min stock, the rest are fine.
 * The first part is always below min and the second always unknown, so a small list shows both.
 */
class FillSparePartTestData extends Command
{
    protected $signature = 'spare-parts:fill-test-data {--site= : The site whose machines\' parts get test data}';

    protected $description = 'V7: fill TEST suppliers, stock and min stock on a site\'s spare parts (not on production).';

    public const SUPPLIERS = ['TEST Supplier Alpha', 'TEST Supplier Beta', 'TEST Supplier Gamma'];

    public function handle(SparePartCatalogService $catalog, StockService $stockService): int
    {
        if (app()->isProduction()) {
            $this->error('This makes test data. It does not run on production.');

            return self::FAILURE;
        }
        $site = Site::query()->find((int) $this->option('site'));
        if (! $site) {
            $this->error('Give --site with the id of an existing site.');

            return self::FAILURE;
        }

        $parts = SparePart::query()
            ->whereHas('places.asset', fn ($q) => $q->where('site_id', $site->id)->where('asset_domain', AssetDomainEnum::INDUSTRIAL))
            ->orderBy('id')
            ->get();

        $counts = ['parts' => $parts->count(), 'stock' => 0, 'below_min' => 0, 'unknown' => 0, 'kept_real' => 0, 'supplier_links' => 0];
        foreach ($parts->values() as $index => $part) {
            $stock = SparePartStock::query()->where(['spare_part_id' => $part->id, 'site_id' => $site->id])->first();
            if ($stock && ! $stock->is_test_data) {
                $counts['kept_real']++;
            } else {
                $kind = match (true) {
                    $index === 0 => 'below',
                    $index === 1 => 'unknown',
                    $part->id % 10 === 3 => 'below',
                    $part->id % 5 === 1 => 'unknown',
                    default => 'ok',
                };
                if ($kind === 'unknown') {
                    if ($stock) {
                        $stockService->forgetTestStock($stock);
                    }
                    $counts['unknown']++;
                } else {
                    $min = 2 + $part->id % 3;
                    $onHand = $kind === 'below' ? max(0, $min - 2) : $min + 1 + $part->id % 7;
                    $catalog->saveStock($part, $site->id, ['quantity_on_hand' => $onHand, 'min_stock' => $min], null, true, true);
                    $counts['stock']++;
                    $counts['below_min'] += $kind === 'below' ? 1 : 0;
                }
            }

            $hasReal = SparePartSupplier::query()->where('spare_part_id', $part->id)->where('is_test_data', false)->exists();
            if (! $hasReal) {
                $names = $part->id % 3 === 0 ? [self::SUPPLIERS[$part->id % 3], self::SUPPLIERS[($part->id + 1) % 3]] : [self::SUPPLIERS[$part->id % 3]];
                foreach ($names as $i => $name) {
                    $catalog->saveSupplier($part, $name, [
                        'supplier_part_number' => 'TEST-' . $part->id,
                        'lead_time' => (1 + $part->id % 4) . ' weeks',
                        'is_preferred' => $i === 0,
                    ], true);
                    $counts['supplier_links']++;
                }
            }
        }

        $this->table(['', 'Count'], [
            ['Parts on the site\'s Industrial machines', $counts['parts']],
            ['Test stock rows written', $counts['stock']],
            ['  of which below min stock', $counts['below_min']],
            ['Left unknown (no stock)', $counts['unknown']],
            ['Real stock kept as it was', $counts['kept_real']],
            ['Test supplier links', $counts['supplier_links']],
        ]);

        return self::SUCCESS;
    }
}
