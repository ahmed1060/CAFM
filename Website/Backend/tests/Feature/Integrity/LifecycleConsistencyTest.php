<?php

namespace Tests\Feature\Integrity;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Events\NotificationEvent;
use App\Http\Requests\Dashboard\Incidents\UpdateIncidentRequest;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Company;
use App\Models\Department;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderPart;
use App\Models\WorkPermit;
use App\Services\PpmPlanService;
use App\Services\UserService;
use App\Services\WorkOrderService;
use App\Services\WorkPermitService;
use App\Support\MaintenanceDepartment;
use App\Support\SiteNotificationRecipients;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CoversPlanAssets;
use Tests\TestCase;

/**
 * P1-34 (plan 1.F): lifecycle consistency. Owner decisions (17 Dec): an inactive site is
 * read-only, an asset never moves to another site, and deleting a PPM plan removes its unstarted
 * orders and is refused while any order has been started.
 */
class LifecycleConsistencyTest extends TestCase
{
    use CoversPlanAssets;
    use RefreshDatabase;

    private Company $company;

    private Site $site;

    private Site $otherSite;

    private Department $maintenance;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Event::fake([NotificationEvent::class]);
        Carbon::setTestNow('2026-12-17 09:00:00');

        $this->company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = $this->makeSite('Gardenia');
        $this->otherSite = $this->makeSite('Lotus');
        $this->maintenance = Department::query()->findOrFail(MaintenanceDepartment::id($this->company->id));
        $this->maintenance->sites()->syncWithoutDetaching([$this->site->id, $this->otherSite->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---- INT-07: an inactive site is read-only ----

    public function test_an_inactive_site_takes_nothing_new_but_its_open_work_goes_on(): void
    {
        $order = $this->makeOrder();
        $elsewhere = $this->makeOrder(['site_id' => $this->otherSite->id]);
        $this->site->update(['status' => SiteStatusEnum::INACTIVE]);

        $this->assertRefused(fn () => $this->makeAsset($this->site), 'site_id');
        $this->assertRefused(fn () => $this->makeOrder(), 'site_id');
        $this->assertRefused(fn () => $this->makePlan($this->site), 'site_id');
        $this->assertRefused(fn () => $elsewhere->update(['site_id' => $this->site->id]), 'site_id');

        // The open order at the inactive site can still be worked and closed.
        $order->update(['status' => WorkOrderStatusEnum::IN_PROGRESS]);
        $order->update(['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now()]);
        $this->assertSame(WorkOrderStatusEnum::CLOSED, (int) $order->refresh()->status);

        // Under maintenance is not inactive.
        $this->otherSite->update(['status' => SiteStatusEnum::UNDER_MAINTENANCE]);
        $this->assertNotNull($this->makeAsset($this->otherSite)->id);
    }

    public function test_a_corrective_request_for_an_inactive_site_is_refused(): void
    {
        $this->signInAsSuperAdmin();
        $this->site->update(['status' => SiteStatusEnum::INACTIVE]);

        $this->postJson('/api/v1/corrective-work-orders', [
            'site_id' => $this->site->id,
            'department_id' => $this->maintenance->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Leak',
        ])->assertStatus(422)->assertJsonValidationErrors('site_id');
        $this->assertSame(0, WorkOrder::query()->count());
    }

    // ---- INT-04: incidents always have a site ----

    public function test_an_incident_keeps_a_site(): void
    {
        $rules = (new UpdateIncidentRequest())->rules();

        $this->assertTrue(Validator::make(['site_id' => null], ['site_id' => $rules['site_id']])->fails());
        $this->assertFalse(Validator::make(['title' => 'x'], ['site_id' => $rules['site_id']])->fails());
    }

    // ---- INT-12: an asset stays at its site; permits keep hand-picked assets ----

    public function test_an_asset_never_moves_to_another_site(): void
    {
        $asset = $this->makeAsset($this->site);

        $this->assertRefused(fn () => $asset->update(['site_id' => $this->otherSite->id]), 'site_id');
        $this->assertSame($this->site->id, (int) $asset->refresh()->site_id);

        $this->signInAsSuperAdmin();
        $this->putJson("/api/v1/assets/{$asset->id}", ['site_id' => $this->otherSite->id])
            ->assertStatus(422)->assertJsonValidationErrors('site_id');

        // Sending the same site, as the edit form does, is fine.
        $asset->update(['site_id' => $this->site->id, 'name' => ['en' => 'Renamed']]);
        $this->assertSame('Renamed', $asset->refresh()->getTranslation('name', 'en'));
    }

    public function test_a_permit_keeps_its_hand_picked_assets_when_its_category_changes(): void
    {
        $cooling = AssetCategory::query()->create(['name' => ['en' => 'Cooling'], 'level' => 1]);
        $pumps = AssetCategory::query()->create(['name' => ['en' => 'Pumps'], 'level' => 1]);
        $chiller = $this->makeAsset($this->site, $cooling->id);
        $pump = $this->makeAsset($this->site, $pumps->id);
        $manual = $this->makeAsset($this->site);

        $permit = WorkPermit::query()->create([
            'site_id' => $this->site->id,
            'asset_category_id' => $cooling->id,
            'checklist_number' => 'WP-'.Str::upper(Str::random(5)),
            'name' => 'Hot work',
            'category' => 1,
            'mandatory' => true,
        ]);
        $permit->assets()->sync([$chiller->id, $manual->id]);

        $service = app(WorkPermitService::class);
        $service->update($permit, ['asset_category_id' => $cooling->id, 'site_id' => $this->site->id]);
        $this->assertEqualsCanonicalizing([$chiller->id, $manual->id], $this->permitAssetIds($permit));

        $service->update($permit->fresh(), ['asset_category_id' => $pumps->id]);
        $this->assertEqualsCanonicalizing([$pump->id, $manual->id], $this->permitAssetIds($permit));
    }

    // ---- INT-19: a site stays in its company ----

    public function test_a_site_stays_in_its_company(): void
    {
        $this->signInAsSuperAdmin();
        $other = Company::query()->create(['name' => 'Other', 'type' => CompanyTypeEnum::CORPORATION]);

        $this->putJson("/api/v1/sites/{$this->site->id}", ['company_id' => $other->id])
            ->assertStatus(422)->assertJsonValidationErrors('company_id');
        $this->assertSame($this->company->id, (int) $this->site->refresh()->company_id);
    }

    // ---- INT-18: notifications go to active users ----

    public function test_site_notifications_skip_users_who_are_not_active(): void
    {
        $active = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $suspended = $this->makeUser(UserRoleEnum::SUPERVISOR, ['status' => UserStatusEnum::SUSPENDED]);
        $inactive = $this->makeUser(UserRoleEnum::SUPERVISOR, ['status' => UserStatusEnum::INACTIVE]);

        $ids = SiteNotificationRecipients::queryForSite($this->site->id)->pluck('users.id')->map(fn ($id) => (int) $id)->all();

        $this->assertContains($active->id, $ids);
        $this->assertNotContains($suspended->id, $ids);
        $this->assertNotContains($inactive->id, $ids);
    }

    // ---- INT-23: spare parts follow the work order's asset ----

    public function test_spare_parts_follow_the_work_orders_asset(): void
    {
        $first = $this->makeAsset($this->site);
        $second = $this->makeAsset($this->site);
        $order = $this->makeOrder(['asset_id' => $first->id]);
        $part = WorkOrderPart::query()->create([
            'work_order_id' => $order->id, 'asset_id' => $first->id, 'description' => 'Belt', 'quantity' => 1,
            'status' => \App\Enums\WorkOrderPartStatusEnum::USED,
        ]);

        $order->update(['asset_id' => $second->id]);

        $this->assertSame($second->id, (int) $part->refresh()->asset_id);
    }

    // ---- INT-09: users who leave hand their open orders back ----

    public function test_a_suspended_technician_hands_back_open_orders_and_keeps_finished_ones(): void
    {
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $held = $this->makeOrder([
            'status' => WorkOrderStatusEnum::ON_HOLD,
            'assigned_to' => $technician->id,
            'on_hold_started_at' => now()->subHour(),
        ]);
        WorkOrderAssignment::query()->create(['work_order_id' => $held->id, 'assigned_to' => $technician->id, 'assigned_by' => $technician->id, 'assigned_at' => now()]);
        $closed = $this->makeOrder(['status' => WorkOrderStatusEnum::CLOSED, 'assigned_to' => $technician->id, 'completed_at' => now()]);

        app(UserService::class)->updateUser($technician, ['status' => UserStatusEnum::SUSPENDED]);

        $held->refresh();
        $this->assertNull($held->assigned_to);
        // CC-28: work on hold stays on hold, its time still stopped.
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $held->status);
        $this->assertNotNull($held->on_hold_started_at);
        $this->assertSame(0, WorkOrderAssignment::query()->where('work_order_id', $held->id)->count());
        $this->assertDatabaseHas('work_order_status_history', ['work_order_id' => $held->id, 'status' => WorkOrderStatusEnum::ON_HOLD]);
        $this->assertSame($technician->id, (int) $closed->refresh()->assigned_to);
    }

    public function test_leaving_a_site_moves_the_current_site_and_hands_back_only_that_sites_orders(): void
    {
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $supervisor->assignedSites()->syncWithoutDetaching([$this->otherSite->id => ['is_primary' => false, 'joined_at' => now()]]);
        $here = $this->makeOrder(['status' => WorkOrderStatusEnum::ASSIGNED, 'assigned_to' => $supervisor->id]);
        $there = $this->makeOrder(['site_id' => $this->otherSite->id, 'status' => WorkOrderStatusEnum::ASSIGNED, 'assigned_to' => $supervisor->id]);

        $user = app(UserService::class)->removeSite($supervisor, $this->site->id);

        $this->assertSame($this->otherSite->id, (int) $user->current_site_id);
        $this->assertNull($here->refresh()->assigned_to);
        $this->assertSame($supervisor->id, (int) $there->refresh()->assigned_to);
    }

    public function test_a_role_change_or_delete_hands_back_open_orders(): void
    {
        $changed = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $deleted = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $first = $this->makeOrder(['status' => WorkOrderStatusEnum::IN_PROGRESS, 'assigned_to' => $changed->id]);
        $second = $this->makeOrder(['status' => WorkOrderStatusEnum::ASSIGNED, 'assigned_to' => $deleted->id]);

        app(UserService::class)->updateUser($changed, [], UserRoleEnum::SUPERVISOR);
        app(UserService::class)->delete($deleted);

        $this->assertNull($first->refresh()->assigned_to);
        $this->assertSame(WorkOrderStatusEnum::SUBMITTED, (int) $first->status);
        $this->assertNull($second->refresh()->assigned_to);
        $this->assertSoftDeleted('users', ['id' => $deleted->id]);
    }

    public function test_a_technician_and_a_client_can_have_more_than_one_site(): void
    {
        // Owner decision (17 Dec): one technician can work in several sites at once,
        // and one client can have several sites.
        $this->signInAsSuperAdmin();

        foreach ([UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER] as $role) {
            $user = $this->makeUser($role);

            $this->postJson("/api/v1/users/{$user->id}/assign-sites", ['site_ids' => [$this->site->id, $this->otherSite->id]])
                ->assertOk();

            $siteIds = $user->refresh()->assignedSites()->pluck('sites.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $expected = collect([$this->site->id, $this->otherSite->id])->sort()->values()->all();
            $this->assertSame($expected, $siteIds, "{$role} keeps both sites");

            $this->postJson("/api/v1/users/{$user->id}/assign-sites", ['site_ids' => []])
                ->assertStatus(422)->assertJsonValidationErrors('site_ids');
        }
    }

    // ---- INT-05 and INT-11: active plans have a schedule, and edits keep it right ----

    public function test_an_active_plan_needs_a_start_date(): void
    {
        $this->signInAsSuperAdmin();
        $payload = [
            'name' => ['en' => 'Monthly', 'ar' => 'شهري'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $this->site->id,
            'department_id' => $this->maintenance->id,
        ];

        $this->postJson('/api/v1/ppm-plans', $payload)->assertStatus(422)->assertJsonValidationErrors('start_date');
        $this->postJson('/api/v1/ppm-plans', array_merge($payload, ['status' => PpmPlanStatusEnum::DRAFT]))->assertSuccessful();
        $this->postJson('/api/v1/ppm-plans', $payload + ['start_date' => '2026-12-20'])
            ->assertSuccessful()
            ->assertJsonPath('data.next_due', fn ($date) => str_starts_with((string) $date, '2026-12-20'));
    }

    public function test_the_lifecycle_health_check_lists_and_fixes_active_plans_without_a_next_due(): void
    {
        $plan = $this->makePlan($this->site, ['start_date' => '2026-01-05']);
        DB::table('ppm_plans')->where('id', $plan->id)->update(['next_due' => null]);

        $this->artisan('health:lifecycle')->expectsOutputToContain('Active PPM plans with no next due date: 1')->assertSuccessful();
        $this->artisan('health:lifecycle', ['--fix' => true])->assertSuccessful();

        $this->assertSame('2027-01-05', Carbon::parse($plan->refresh()->next_due)->toDateString());
    }

    public function test_a_new_frequency_moves_the_next_due_date_to_the_new_schedule(): void
    {
        $plan = $this->makePlan($this->site, ['start_date' => '2026-01-05', 'next_due' => '2027-01-05']);

        app(PpmPlanService::class)->update($plan, ['frequency' => FrequencyEnum::MONTHLY]);

        $this->assertSame('2027-01-05', Carbon::parse($plan->refresh()->next_due)->toDateString());

        $plan = $this->makePlan($this->site, ['frequency' => FrequencyEnum::YEARLY, 'start_date' => '2026-01-05', 'next_due' => '2027-01-05']);
        app(PpmPlanService::class)->update($plan, ['frequency' => FrequencyEnum::MONTHLY]);

        $this->assertSame('2027-01-05', Carbon::parse($plan->refresh()->next_due)->toDateString());

        app(PpmPlanService::class)->update($plan->refresh(), ['frequency' => FrequencyEnum::WEEKLY]);
        // Weekly from 5 Jan 2026 (a Monday): the first date on or after 17 Dec 2026 is 21 Dec.
        $this->assertSame('2026-12-21', Carbon::parse($plan->refresh()->next_due)->toDateString());
    }

    // ---- INT-16 and CLS-08: every PPM order has checklist tasks ----

    public function test_a_plan_refuses_an_asset_that_none_of_its_checklists_covers(): void
    {
        $this->signInAsSuperAdmin();
        $covered = $this->makeAsset($this->site);
        $uncovered = $this->makeAsset($this->site);
        $probe = $this->makePlan($this->site);
        $probe->assets()->attach($covered->id);
        $checklist = $this->coverAsset($probe, $covered);

        $payload = [
            'name' => ['en' => 'Monthly', 'ar' => 'شهري'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'start_date' => '2026-12-20',
            'site_id' => $this->site->id,
            'department_id' => $this->maintenance->id,
            'checklist_ids' => [$checklist->id],
        ];

        $this->postJson('/api/v1/ppm-plans', $payload + ['asset_ids' => [$covered->id, $uncovered->id]])
            ->assertStatus(422)->assertJsonValidationErrors('asset_ids');
        $this->postJson('/api/v1/ppm-plans', $payload + ['asset_ids' => [$covered->id]])->assertSuccessful();
    }

    public function test_the_generator_skips_an_uncovered_asset_and_leaves_building_and_floor_empty(): void
    {
        $now = now();
        $buildingId = DB::table('buildings')->insertGetId([
            'site_id' => $this->site->id, 'name' => json_encode(['en' => 'Building A'], JSON_THROW_ON_ERROR),
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('floors')->insert([
            'building_id' => $buildingId, 'name' => json_encode(['en' => 'Floor 1'], JSON_THROW_ON_ERROR),
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $plan = $this->makePlan($this->site, ['next_due' => '2026-12-17']);
        $covered = $this->makeAsset($this->site);
        $uncovered = $this->makeAsset($this->site);
        $plan->assets()->attach([$covered->id, $uncovered->id]);
        $this->coverAsset($plan, $covered);

        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        $order = WorkOrder::query()->where('ppm_plan_id', $plan->id)->sole();
        $this->assertSame($covered->id, (int) $order->asset_id);
        $this->assertSame($this->site->id, (int) $order->site_id);
        $this->assertNull($order->building_id);
        $this->assertNull($order->floor_id);
        $this->assertSame(1, $order->maintenanceTasks()->count());
    }

    public function test_a_ppm_order_with_no_tasks_cannot_be_completed(): void
    {
        $plan = $this->makePlan($this->site);
        $order = $this->makeOrder([
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => '2026-12-17',
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
        ]);

        try {
            app(WorkOrderService::class)->completeOpenPpm($order);
            $this->fail('A PPM order with no tasks must not be completed.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('no checklist tasks', implode(' ', $e->validator->errors()->all()));
        }
        $this->assertSame(WorkOrderStatusEnum::IN_PROGRESS, (int) $order->refresh()->status);
    }

    // ---- INT-22: deleting a plan ----

    public function test_deleting_a_plan_removes_its_unstarted_orders_and_keeps_history(): void
    {
        $plan = $this->makePlan($this->site);
        $submitted = $this->makePpmOrder($plan, WorkOrderStatusEnum::SUBMITTED);
        $assigned = $this->makePpmOrder($plan, WorkOrderStatusEnum::ASSIGNED);
        $closed = $this->makePpmOrder($plan, WorkOrderStatusEnum::CLOSED, ['completed_at' => now()]);

        $this->signInAsSuperAdmin();
        $this->deleteJson("/api/v1/ppm-plans/{$plan->id}")->assertOk();

        $this->assertSoftDeleted('ppm_plans', ['id' => $plan->id]);
        $this->assertSoftDeleted('work_orders', ['id' => $submitted->id]);
        $this->assertSoftDeleted('work_orders', ['id' => $assigned->id]);
        $this->assertNotSoftDeleted('work_orders', ['id' => $closed->id]);
    }

    public function test_deleting_a_plan_is_refused_while_an_order_is_started(): void
    {
        $plan = $this->makePlan($this->site);
        $waiting = $this->makePpmOrder($plan, WorkOrderStatusEnum::SUBMITTED);
        $this->makePpmOrder($plan, WorkOrderStatusEnum::IN_PROGRESS);

        $this->signInAsSuperAdmin();
        $this->deleteJson("/api/v1/ppm-plans/{$plan->id}")->assertStatus(422)->assertJsonValidationErrors('ppm_plan');

        $this->assertNotSoftDeleted('ppm_plans', ['id' => $plan->id]);
        $this->assertNotSoftDeleted('work_orders', ['id' => $waiting->id]);
    }

    // ---- helpers ----

    private function assertRefused(callable $action, string $field): void
    {
        try {
            $action();
            $this->fail("Expected a validation error on {$field}.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    /** @return list<int> */
    private function permitAssetIds(WorkPermit $permit): array
    {
        return $permit->fresh()->assets()->pluck('assets.id')->map(fn ($id) => (int) $id)->all();
    }

    private function signInAsSuperAdmin(): User
    {
        $user = User::factory()->create(['status' => UserStatusEnum::ACTIVE]);
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($user);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeUser(string $role, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'current_site_id' => $this->site->id,
            'status' => UserStatusEnum::ACTIVE,
        ], $attributes));
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([$this->site->id => ['is_primary' => true, 'joined_at' => now()]]);
        $user->assignedDepartments()->syncWithoutDetaching([$this->maintenance->id]);

        return $user;
    }

    private function makeSite(string $name): Site
    {
        return Site::query()->create([
            'company_id' => $this->company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function makeAsset(Site $site, ?int $categoryId = null): Asset
    {
        return Asset::query()->create([
            'serial_number' => 'AST-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Chiller', 'ar' => 'تشيلر'],
            'category_id' => $categoryId,
            'site_id' => $site->id,
            'status' => 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makePlan(Site $site, array $overrides = []): PpmPlan
    {
        return PpmPlan::query()->create(array_merge([
            'plan_number' => 'PPM-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'خطة'],
            'frequency' => FrequencyEnum::YEARLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'next_due' => '2027-01-05',
            'site_id' => $site->id,
            'department_id' => $this->maintenance->id,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeOrder(array $overrides = []): WorkOrder
    {
        return WorkOrder::query()->create(array_merge([
            'site_id' => $this->site->id,
            'department_id' => $this->maintenance->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'P1-34 test',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => User::factory()->create()->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makePpmOrder(PpmPlan $plan, int $status, array $overrides = []): WorkOrder
    {
        return $this->makeOrder(array_merge([
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => Carbon::now()->addDays(random_int(1, 300))->toDateString(),
            'status' => $status,
        ], $overrides));
    }
}
