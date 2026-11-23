<?php

namespace App\Console\Commands;

use App\Models\Building;
use App\Models\Floor;
use App\Models\Site;
use Illuminate\Console\Command;

class EnsureSiteBuildingsAndFloors extends Command
{
    protected $signature = 'sites:ensure-buildings-floors
                            {--site=* : Limit to specific site id(s); repeat flag or use once per id. Omit for all sites.}';

    protected $description = 'Create default buildings (1 & 2) and floors per building for sites, skipping existing rows (idempotent).';

    /**
     * @return array<int, array{en: string, ar: string, desc_en: string, desc_ar: string}>
     */
    private function buildingTemplates(): array
    {
        return [
            [
                'en' => 'Building 1',
                'ar' => 'المبنى 1',
                'desc_en' => 'Main building',
                'desc_ar' => 'المبنى الرئيسي',
            ],
            [
                'en' => 'Building 2',
                'ar' => 'المبنى 2',
                'desc_en' => 'Secondary building',
                'desc_ar' => 'المبنى الثانوي',
            ],
        ];
    }

    /**
     * @return array<int, array{en: string, ar: string}>
     */
    private function floorNameTemplates(): array
    {
        return [
            ['en' => 'Ground Floor', 'ar' => 'الطابق الأرضي'],
            ['en' => 'Floor 1', 'ar' => 'الطابق 1'],
            ['en' => 'Floor 2', 'ar' => 'الطابق 2'],
            ['en' => 'Floor 3', 'ar' => 'الطابق 3'],
        ];
    }

    public function handle(): int
    {
        $siteIds = array_filter(array_map('intval', (array) $this->option('site')));

        $sitesQuery = Site::query()->orderBy('id');
        if ($siteIds !== []) {
            $sitesQuery->whereIn('id', $siteIds);
        }

        $sites = $sitesQuery->get();

        if ($sites->isEmpty()) {
            $this->warn('No sites found.');

            return self::FAILURE;
        }

        $buildingsCreated = 0;
        $floorsCreated = 0;

        foreach ($sites as $site) {
            foreach ($this->buildingTemplates() as $tpl) {
                $exists = Building::where('site_id', $site->id)
                    ->where('name->en', $tpl['en'])
                    ->first();

                if ($exists) {
                    continue;
                }

                Building::create([
                    'site_id' => $site->id,
                    'name' => [
                        'en' => $tpl['en'],
                        'ar' => $tpl['ar'],
                    ],
                    'description' => [
                        'en' => $tpl['desc_en'],
                        'ar' => $tpl['desc_ar'],
                    ],
                ]);
                $buildingsCreated++;
            }

            $this->line('Site '.$site->id.': ensured buildings.');
        }

        $buildingQuery = Building::query()->whereIn('site_id', $sites->pluck('id'));

        foreach ($buildingQuery->cursor() as $building) {
            foreach ($this->floorNameTemplates() as $name) {
                $enLabel = $name['en'];
                $floorExists = Floor::where('building_id', $building->id)
                    ->where('name->en', $enLabel)
                    ->exists();

                if ($floorExists) {
                    continue;
                }

                Floor::create([
                    'building_id' => $building->id,
                    'name' => $name,
                    'description' => ['en' => null, 'ar' => null],
                ]);
                $floorsCreated++;
            }
        }

        $this->info("Buildings created: {$buildingsCreated}");
        $this->info("Floors created: {$floorsCreated}");

        return self::SUCCESS;
    }
}
