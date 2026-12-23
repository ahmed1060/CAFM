<?php

namespace Tests\Feature\Broadcasting;

use App\Enums\ExportBatchStatus;
use App\Enums\ExportBatchType;
use App\Enums\UserRoleEnum;
use App\Models\ExportBatch;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-36 (TEST-03): who may listen on the private channels in routes/channels.php.
 * Uses the Pusher protocol (the same one Reverb speaks) with made-up keys, so the real
 * channel rules run; no connection to any server is made.
 */
class ChannelAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
            'broadcasting.connections.pusher.app_id' => 'test-app',
            'broadcasting.connections.pusher.options' => ['cluster' => 'mt1'],
        ]);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');

        $site = Site::factory()->create();
        $this->user = $this->member(UserRoleEnum::TECHNICIAN, $site);
        $this->otherUser = $this->member(UserRoleEnum::TECHNICIAN, $site);
    }

    public function test_a_user_listens_only_on_their_own_notification_channel(): void
    {
        Sanctum::actingAs($this->user);

        $this->auth('private-App.Models.User.'.$this->user->id)->assertOk()->assertJsonStructure(['auth']);
        $this->auth('private-App.Models.User.'.$this->otherUser->id)->assertForbidden();
    }

    public function test_a_super_admin_may_listen_on_any_users_notification_channel(): void
    {
        Sanctum::actingAs($this->member(UserRoleEnum::SUPER_ADMIN, Site::factory()->create()));

        $this->auth('private-App.Models.User.'.$this->user->id)->assertOk();
    }

    public function test_import_progress_is_private_to_the_user_who_started_it(): void
    {
        Sanctum::actingAs($this->user);

        $this->auth('private-import-batches.'.$this->user->id)->assertOk();
        $this->auth('private-import-batches.'.$this->otherUser->id)->assertForbidden();

        // Even a super admin can't follow someone else's import.
        Sanctum::actingAs($this->member(UserRoleEnum::SUPER_ADMIN, Site::factory()->create()));
        $this->auth('private-import-batches.'.$this->user->id)->assertForbidden();
    }

    public function test_export_progress_is_private_to_the_user_who_started_it(): void
    {
        $batch = ExportBatch::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->user->id,
            'type' => ExportBatchType::COMPANIES,
            'status' => ExportBatchStatus::PENDING,
            'options' => [],
        ]);

        Sanctum::actingAs($this->user);
        $this->auth('private-export-batches.'.$batch->uuid)->assertOk();
        $this->auth('private-export-batches.'.Str::uuid())->assertForbidden();

        Sanctum::actingAs($this->otherUser);
        $this->auth('private-export-batches.'.$batch->uuid)->assertForbidden();

        // Even a super admin can't follow someone else's export.
        Sanctum::actingAs($this->member(UserRoleEnum::SUPER_ADMIN, Site::factory()->create()));
        $this->auth('private-export-batches.'.$batch->uuid)->assertForbidden();
    }

    public function test_a_guest_cannot_listen_on_any_channel(): void
    {
        $this->auth('private-App.Models.User.'.$this->user->id)->assertUnauthorized();
    }

    private function auth(string $channel): TestResponse
    {
        return $this->postJson('/broadcasting/auth', ['channel_name' => $channel, 'socket_id' => '1234.5678']);
    }

    private function member(string $role, Site $site): User
    {
        $user = User::factory()->create(['current_site_id' => $site->id]);
        $user->assignRole($role);

        return $user;
    }
}
