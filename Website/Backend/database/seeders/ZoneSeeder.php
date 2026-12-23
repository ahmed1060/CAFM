<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Zone;

class ZoneSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $buildings = Building::all();

        if ($buildings->isEmpty()) {
            $this->command->warn('No buildings found. Please run BuildingSeeder first.');

            return;
        }

        foreach ($buildings as $building) {
            // Each zone now also needs site_id (same site as the building)
            $siteId = $building->site_id;

            // Create zones for each building
            $zone1 = Zone::create([
                'site_id' => $siteId,
                'building_id' => $building->id,
                'name' => [
                    'en' => 'Zone A',
                    'ar' => 'المنطقة أ',
                ],
                'zone_type' => [
                    'en' => 'Area',
                    'ar' => 'منطقة',
                ],
                'description' => [
                    'en' => 'Main area of the site',
                    'ar' => 'المنطقة الرئيسية للموقع',
                ],
            ]);

            $zone2 = Zone::create([
                'site_id' => $siteId,
                'building_id' => $building->id,
                'name' => [
                    'en' => 'Zone B',
                    'ar' => 'المنطقة ب',
                ],
                'zone_type' => [
                    'en' => 'Block',
                    'ar' => 'مبنى',
                ],
                'description' => [
                    'en' => 'Secondary block',
                    'ar' => 'المبنى الثانوي',
                ],
            ]);

            $this->command->info("Created zones for building: {$building->getTranslation('name', 'en')}");
        }

        $this->command->info('Sample zones created successfully!');
    }
}
