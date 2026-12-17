<?php

namespace Tests\Feature\SystemLogs;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\SystemLog;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SystemLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_record_persists_when_sync_and_not_in_transaction(): void
    {
        config(['system_logs.sync' => true]);

        $this->app->make(\App\Services\SystemLogService::class)->record(
            SystemLogAction::ASSET_CREATED,
            null,
            null,
            null,
            null,
            ['probe' => true]
        );

        $this->assertDatabaseHas('system_logs', [
            'action' => SystemLogAction::ASSET_CREATED,
        ]);
    }

    public function test_record_not_persisted_when_outer_transaction_rolls_back(): void
    {
        config(['system_logs.sync' => true]);

        DB::beginTransaction();

        $this->app->make(\App\Services\SystemLogService::class)->record(
            SystemLogAction::ASSET_DELETED,
            \App\Models\Asset::class,
            123,
            ['id' => 123],
            null
        );

        DB::rollBack();

        $this->assertDatabaseCount('system_logs', 0);
    }

    public function test_system_logs_index_forbidden_without_permission(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create([
            'name' => 'TestCo',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site 1', 'ar' => 'Site 1'],
            'site_code' => 'S1',
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $user = User::factory()->create(['current_site_id' => $site->id]);
        $user->assignedSites()->syncWithoutDetaching([$site->id => [
            'is_primary' => true,
            'joined_at' => now(),
        ]]);
        $user->assignRole(UserRoleEnum::SITE_MANAGER);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/system-logs')->assertForbidden();
    }

    public function test_system_logs_index_ok_for_super_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($user);

        SystemLog::query()->create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'subject_id' => null,
            'subject_type' => null,
            'actor_id' => $user->id,
            'actor_type' => User::class,
            'action' => SystemLogAction::ASSET_CREATED,
            'old_values' => null,
            'new_values' => null,
            'metadata' => null,
            'site_id' => null,
            'company_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'created_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/system-logs?action='.SystemLogAction::ASSET_CREATED);

        $response->assertOk()
            ->assertJsonPath('data.0.action', SystemLogAction::ASSET_CREATED);
    }
}
