<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationStatusEnum;
use App\Enums\UserRoleEnum;
use App\Models\Notification;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * PATCH /notifications/{id}/read marks one notification read on purpose (FE-11), so the web
 * no longer needs a GET with a side effect.
 */
class MarkNotificationReadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_the_owner_marks_one_notification_read(): void
    {
        $me = $this->signIn();
        $first = $this->notificationFor($me);
        $second = $this->notificationFor($me);

        $this->patchJson("/api/v1/notifications/{$first->id}/read")
            ->assertOk()
            ->assertJsonPath('data.id', $first->id);

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNull($second->fresh()->read_at);
        $this->getJson('/api/v1/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_notifications_count', 1);
    }

    public function test_marking_it_again_keeps_the_first_read_time(): void
    {
        $me = $this->signIn();
        $notification = $this->notificationFor($me);

        Carbon::setTestNow('2026-12-17 10:00:00');
        $this->patchJson("/api/v1/notifications/{$notification->id}/read")->assertOk();
        Carbon::setTestNow('2026-12-17 11:00:00');
        $this->patchJson("/api/v1/notifications/{$notification->id}/read")->assertOk();
        Carbon::setTestNow();

        $this->assertSame('2026-12-17 10:00:00', $notification->fresh()->read_at->format('Y-m-d H:i:s'));
    }

    public function test_someone_else_cannot_mark_my_notification_read(): void
    {
        $owner = User::factory()->create();
        $notification = $this->notificationFor($owner);
        $this->signIn();

        $this->patchJson("/api/v1/notifications/{$notification->id}/read")->assertForbidden();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_a_missing_notification_is_not_found(): void
    {
        $this->signIn();

        $this->patchJson('/api/v1/notifications/999999/read')->assertNotFound();
    }

    public function test_opening_a_notification_still_marks_it_read_for_installed_mobile_builds(): void
    {
        $me = $this->signIn();
        $notification = $this->notificationFor($me);

        $this->getJson("/api/v1/notifications/{$notification->id}")->assertOk();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    private function signIn(): User
    {
        $user = User::factory()->create();
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($user);

        return $user;
    }

    private function notificationFor(User $user): Notification
    {
        return Notification::query()->create([
            'user_id' => $user->id,
            'title' => 'Hello',
            'content' => 'Hello',
            'status' => NotificationStatusEnum::VISIBLE,
        ]);
    }
}
