<?php

namespace Database\Seeders;

use App\Models\Site;
use App\Models\SiteServiceSla;

class SiteServiceSlaSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $sites = Site::with('departments')->get();

        if ($sites->isEmpty()) {
            $this->command?->warn('No sites found. Please run SiteSeeder first.');

            return;
        }

        // Numeric mapping for priority levels
        // 1 = emergency, 2 = high, 3 = medium, 4 = low
        $priorityMap = [
            'emergency' => 1,
            'high' => 2,
            'medium' => 3,
            'low' => 4,
        ];

        // Base SLA minutes per priority (example defaults)
        $priorityConfigs = [
            'emergency' => [
                'response_during' => 20,
                'resolution_during' => 4 * 60,
                'response_after' => 45,
                'resolution_after' => 8 * 60,
            ],
            'high' => [
                'response_during' => 60,
                'resolution_during' => 8 * 60,
                'response_after' => 2 * 60,
                'resolution_after' => 24 * 60,
            ],
            'medium' => [
                'response_during' => 4 * 60,
                'resolution_during' => 24 * 60,
                'response_after' => 8 * 60,
                'resolution_after' => 48 * 60,
            ],
            'low' => [
                'response_during' => 8 * 60,
                'resolution_during' => 48 * 60,
                'response_after' => 24 * 60,
                'resolution_after' => 72 * 60,
            ],
        ];

        foreach ($sites as $site) {
            // P1-31 (D1): the SLA is set per department the site offers.
            foreach ($site->departments as $department) {
                foreach ($priorityConfigs as $priorityKey => $config) {
                    SiteServiceSla::updateOrCreate(
                        [
                            'site_id' => $site->id,
                            'department_id' => $department->id,
                            'priority' => $priorityMap[$priorityKey],
                        ],
                        [
                            'response_time_during_minutes' => $config['response_during'],
                            'resolution_time_during_minutes' => $config['resolution_during'],
                            'response_time_after_minutes' => $config['response_after'],
                            'resolution_time_after_minutes' => $config['resolution_after'],
                        ]
                    );
                }
            }
        }

        $this->command?->info('Site service SLA configurations created successfully for each site, department and priority.');
    }
}
