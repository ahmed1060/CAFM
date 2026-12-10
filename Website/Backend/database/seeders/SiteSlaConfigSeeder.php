<?php

namespace Database\Seeders;

use App\Models\Site;
use App\Models\SiteSlaConfig;

class SiteSlaConfigSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $sites = Site::all();

        if ($sites->isEmpty()) {
            $this->command?->warn('No sites found. Please run SiteSeeder first.');

            return;
        }

        foreach ($sites as $site) {
            // Example SLA levels per site (you can adjust times later from UI)
            SiteSlaConfig::create([
                'site_id' => $site->id,
                'priority_level' => 'P1',
                'response_time_minutes' => 15,
                'resolution_time_minutes' => 240,
            ]);

            SiteSlaConfig::create([
                'site_id' => $site->id,
                'priority_level' => 'P2',
                'response_time_minutes' => 30,
                'resolution_time_minutes' => 480,
            ]);

            SiteSlaConfig::create([
                'site_id' => $site->id,
                'priority_level' => 'P3',
                'response_time_minutes' => 60,
                'resolution_time_minutes' => 720,
            ]);
        }

        $this->command?->info('Site SLA configs created successfully for each site.');
    }
}
