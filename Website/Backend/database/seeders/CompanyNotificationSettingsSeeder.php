<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Services\NotificationSettingsService;
use App\Support\NotificationSettings;
use Illuminate\Database\Seeder;

class CompanyNotificationSettingsSeeder extends Seeder
{
    public function __construct(private NotificationSettingsService $notificationSettingsService)
    {
    }

    public function run(): void
    {
        $defaults = NotificationSettings::defaults();

        $updated = 0;
        Company::query()->chunkById(200, function ($companies) use ($defaults, &$updated) {
            foreach ($companies as $company) {
                $company->update([
                    'notification_settings' => $this->notificationSettingsService->normalize(
                        is_array($company->notification_settings) ? array_merge($defaults, $company->notification_settings) : $defaults
                    ),
                ]);

                $this->notificationSettingsService->applyCompanyToSites($company->fresh());
                $updated++;
            }
        });

        $this->command?->info("Company notification settings seeded for {$updated} companies (and synced to sites).");
    }
}
