<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Site;
use Illuminate\Database\Seeder;

class BuildingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sites = Site::all();

        if ($sites->isEmpty()) {
            $this->command->warn('No sites found. Please run SiteSeeder first.');

            return;
        }

        foreach ($sites as $site) {
            // Create buildings for each site
            $building1 = Building::create([
                'site_id' => $site->id,
                'name' => [
                    'en' => 'Building 1',
                    'ar' => 'المبنى 1',
                ],
                'description' => [
                    'en' => 'Main building',
                    'ar' => 'المبنى الرئيسي',
                ],
            ]);

            $building2 = Building::create([
                'site_id' => $site->id,
                'name' => [
                    'en' => 'Building 2',
                    'ar' => 'المبنى 2',
                ],
                'description' => [
                    'en' => 'Secondary building',
                    'ar' => 'المبنى الثانوي',
                ],
            ]);

            $this->command->info("Created buildings for site: {$site->getTranslation('name', 'en')}");
        }

        $this->command->info('Sample buildings created successfully!');
    }
}
