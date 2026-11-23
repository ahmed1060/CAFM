<?php

namespace Tests\Feature\Users;

use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Models\SystemLog;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserShowRecentActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_user_includes_recent_activity_from_system_logs(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $viewer = User::factory()->create();
        $viewer->assignRole(UserRoleEnum::SUPER_ADMIN);

        $subject = User::factory()->create();

        SystemLog::query()->create([
            'uuid' => (string) Str::uuid(),
            'subject_id' => 99,
            'subject_type' => WorkOrder::class,
            'actor_id' => $subject->id,
            'actor_type' => User::class,
            'action' => SystemLogAction::WORK_ORDER_COMPLETED,
            'old_values' => null,
            'new_values' => ['wo_number' => 'WO-2026-045'],
            'metadata' => null,
            'site_id' => null,
            'company_id' => null,
            'ip_address' => null,
            'user_agent' => null,
            'created_at' => now(),
        ]);

        Sanctum::actingAs($viewer);

        $response = $this->getJson('/api/v1/users/'.$subject->id);

        $response->assertOk()
            ->assertJsonPath('data.recent_activity.0.action', SystemLogAction::WORK_ORDER_COMPLETED)
            ->assertJsonPath('data.recent_activity.0.detail', 'WO-2026-045')
            ->assertJsonPath('data.recent_activity.0.title', 'Work order completed');
    }
}
