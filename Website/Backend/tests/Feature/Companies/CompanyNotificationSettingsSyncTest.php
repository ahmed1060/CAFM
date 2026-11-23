<?php

namespace Tests\Feature\Companies;

use App\Models\Company;
use App\Models\Site;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyNotificationSettingsSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_company_notification_settings_force_syncs_sites(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create([
            'name' => 'A',
            'type' => 1,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => 1,
        ]);

        $super = \App\Models\User::factory()->create(['current_site_id' => $site->id]);
        $super->assignRole(\App\Enums\UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($super);

        $this->putJson('/api/v1/companies/' . $company->id, [
            'notification_settings' => [
                'email' => false,
                'push' => false,
                'daily_summary' => false,
            ],
        ])->assertOk();

        $site = $site->fresh();

        $this->assertIsArray($site->notification_settings);
        $this->assertSame(false, $site->notification_settings['email']);
        $this->assertSame(false, $site->notification_settings['push']);
        $this->assertSame(false, $site->notification_settings['daily_summary']);
    }
}
