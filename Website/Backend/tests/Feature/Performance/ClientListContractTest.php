<?php

namespace Tests\Feature\Performance;

use App\Enums\NotificationStatusEnum;
use App\Enums\UserRoleEnum;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Notification;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-40: what the web and mobile performance work on phase1-moez needs from the API.
 * The floor lists send units_count (PERF-FE-03); the technician's task list and the
 * notification list page with ?page and per_page (MOB-14).
 */
class ClientListContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_building_floor_list_sends_each_floors_unit_count(): void
    {
        $this->signInSuperAdmin();
        $building = Building::factory()->create();
        $busy = Floor::factory()->create(['building_id' => $building->id]);
        $empty = Floor::factory()->create(['building_id' => $building->id]);
        Unit::factory()->count(3)->create(['floor_id' => $busy->id]);
        Unit::factory()->create(['floor_id' => $busy->id])->delete();

        $floors = collect($this->getJson("/api/v1/buildings/{$building->id}/floors")->assertOk()->json('data'))
            ->keyBy('id');

        $this->assertSame(3, $floors[$busy->id]['units_count']);
        $this->assertSame(0, $floors[$empty->id]['units_count']);
    }

    public function test_the_floor_list_sends_each_floors_unit_count(): void
    {
        $this->signInSuperAdmin();
        $floor = Floor::factory()->create();
        Unit::factory()->count(2)->create(['floor_id' => $floor->id]);

        $floors = collect($this->getJson('/api/v1/floors')->assertOk()->json('data'))->keyBy('id');

        $this->assertSame(2, $floors[$floor->id]['units_count']);
    }

    public function test_one_floor_without_a_count_leaves_units_count_out(): void
    {
        $this->signInSuperAdmin();
        $floor = Floor::factory()->create();

        $this->getJson("/api/v1/floors/{$floor->id}")->assertOk()->assertJsonMissingPath('data.units_count');
    }

    public function test_my_assigned_work_orders_page_with_page_and_per_page(): void
    {
        $me = $this->signInSuperAdmin();
        WorkOrder::factory()->count(3)->create(['assigned_to' => $me->id]);
        WorkOrder::factory()->create();

        $first = $this->getJson('/api/v1/work-orders/my-assigned?page=1&per_page=2')->assertOk();
        $this->assertCount(2, $first->json('data'));
        $this->assertSame(3, $first->json('meta.total'));
        $this->assertSame(2, $first->json('meta.last_page'));

        $second = $this->getJson('/api/v1/work-orders/my-assigned?page=2&per_page=2')->assertOk();
        $this->assertCount(1, $second->json('data'));
        $this->assertSame(2, $second->json('meta.current_page'));
    }

    public function test_the_notification_list_pages_with_page_and_per_page(): void
    {
        $me = $this->signInSuperAdmin();
        foreach (range(1, 3) as $n) {
            Notification::query()->create([
                'user_id' => $me->id,
                'title' => "Notice {$n}",
                'content' => "Notice {$n}",
                'status' => NotificationStatusEnum::VISIBLE,
            ]);
        }

        $second = $this->getJson('/api/v1/notifications?page=2&per_page=2')->assertOk();

        $this->assertCount(1, $second->json('data'));
        $this->assertSame(3, $second->json('meta.total'));
        $this->assertSame(2, $second->json('meta.current_page'));
    }

    private function signInSuperAdmin(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($user);

        return $user;
    }
}
