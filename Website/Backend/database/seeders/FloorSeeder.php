<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Floor;

class FloorSeeder extends DemoSeeder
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

        $floorNames = [
            ['en' => 'Ground Floor', 'ar' => 'الطابق الأرضي'],
            ['en' => 'Floor 1', 'ar' => 'الطابق 1'],
            ['en' => 'Floor 2', 'ar' => 'الطابق 2'],
            ['en' => 'Floor 3', 'ar' => 'الطابق 3'],
        ];

        foreach ($buildings as $building) {
            foreach ($floorNames as $name) {
                $enLabel = $name['en'];
                $exists = Floor::where('building_id', $building->id)
                    ->where('name->en', $enLabel)
                    ->first();

                if (! $exists) {
                    Floor::create([
                        'building_id' => $building->id,
                        'name' => $name,
                        'description' => ['en' => null, 'ar' => null],
                    ]);
                }
            }
        }

        $this->command->info('Floors created successfully.');
    }
}
