<?php

namespace Tests\Feature\Sites;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Building;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CoversPlanAssets;
use Tests\TestCase;

/**
 * P1-27 (DB-04, BE-20, DB-01) with the owner's decisions of 15 Dec:
 * - deleting a site first archives it: plans pause, open work orders freeze,
 *   it disappears for everyone but the super admin, and a restore undoes it;
 * - deleting an archived site removes everything under it but keeps work orders;
 * - PPM orders are generated only for Active and Under maintenance sites;
 * - a company with live sites cannot be deleted;
 * - a hard delete can no longer wipe work-order history.
 */
class SiteArchiveTest extends TestCase
{
    use CoversPlanAssets;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-05-12 09:00:00'));
        $this->seed(RolePermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_first_delete_archives_the_site_and_freezes_its_work(): void
    {
        $f = $this->fixture();
        $otherSiteId = $this->createSite($f['company_id'], 'Other Site');

        $onlyHere = $this->member($f['site_id']);
        $alsoElsewhere = $this->member($f['site_id']);
        DB::table('site_memberships')->insert([
            'user_id' => $alsoElsewhere->id, 'site_id' => $otherSiteId, 'is_primary' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Sanctum::actingAs($this->superAdmin());
        $this->deleteJson("/api/v1/sites/{$f['site_id']}")->assertOk();

        $row = DB::table('sites')->where('id', $f['site_id'])->first();
        $this->assertNull($row->deleted_at, 'An archived site is not deleted.');
        $this->assertNotNull($row->archived_at);

        $plan = $f['plan']->refresh();
        $this->assertSame(PpmPlanStatusEnum::PAUSED, (int) $plan->status);
        $this->assertTrue((bool) $plan->paused_by_site_archive);

        $order = $f['work_order']->refresh();
        $this->assertSame(WorkOrderStatusEnum::ASSIGNED, (int) $order->status, 'Frozen orders keep their state.');
        $this->assertNotNull($order->on_hold_started_at, 'The SLA is on hold.');
        $this->assertSame($f['site_id'], (int) $order->site->id, 'History still shows its site.');

        $this->assertSame($otherSiteId, (int) $alsoElsewhere->refresh()->current_site_id);
        $this->assertSame($f['site_id'], (int) $onlyHere->refresh()->current_site_id);
        $this->assertSame(2, DB::table('site_memberships')->where('site_id', $f['site_id'])->count(), 'Memberships are kept.');

        $this->assertNull(Site::query()->find($f['site_id']), 'Hidden from normal queries.');
        $this->getJson("/api/v1/sites/{$f['site_id']}")->assertNotFound();
        $this->assertNotContains($f['site_id'], collect($this->getJson('/api/v1/sites?per_page=100')->assertOk()->json('data'))->pluck('id')->all());
        $this->assertContains($f['site_id'], collect($this->getJson('/api/v1/sites/archived')->assertOk()->json('data'))->pluck('id')->all());
        $this->getJson("/api/v1/sites/archived/{$f['site_id']}")->assertOk()->assertJsonPath('data.id', $f['site_id']);

        $this->artisan('ppm:generate-work-orders')->assertSuccessful();
        $this->assertSame(0, WorkOrder::query()->where('ppm_plan_id', $f['plan']->id)->count());
    }

    public function test_the_archive_names_who_archived_the_site(): void
    {
        $f = $this->fixture();
        $admin = $this->superAdmin();
        Sanctum::actingAs($admin);
        $this->deleteJson("/api/v1/sites/{$f['site_id']}")->assertOk();

        $expected = ['id' => $admin->id, 'name' => $admin->full_name];
        $this->getJson('/api/v1/sites/archived')->assertOk()->assertJsonPath('data.0.archived_by', $expected);
        $this->getJson("/api/v1/sites/archived/{$f['site_id']}")->assertOk()->assertJsonPath('data.archived_by', $expected);

        $this->postJson("/api/v1/sites/archived/{$f['site_id']}/restore")->assertOk();
        $this->getJson("/api/v1/sites/{$f['site_id']}")->assertOk()->assertJsonPath('data.archived_by', null);
    }

    public function test_only_the_super_admin_sees_the_archive(): void
    {
        $f = $this->fixture();
        Sanctum::actingAs($this->superAdmin());
        $this->deleteJson("/api/v1/sites/{$f['site_id']}")->assertOk();

        $admin = User::factory()->create();
        $admin->assignRole(UserRoleEnum::ADMIN);
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/sites/archived')->assertForbidden();
        $this->getJson("/api/v1/sites/archived/{$f['site_id']}")->assertForbidden();
        $this->postJson("/api/v1/sites/archived/{$f['site_id']}/restore")->assertForbidden();
        $this->deleteJson("/api/v1/sites/archived/{$f['site_id']}")->assertForbidden();
    }

    public function test_restore_brings_back_only_what_the_archive_paused(): void
    {
        $f = $this->fixture();
        $pausedBefore = $this->createPlan($f['site_id'], 'PPM-2002', PpmPlanStatusEnum::PAUSED);
        $targetBefore = $f['work_order']->target_resolution_at->copy();

        Sanctum::actingAs($this->superAdmin());
        $this->deleteJson("/api/v1/sites/{$f['site_id']}")->assertOk();

        Carbon::setTestNow(now()->addMinutes(90));
        $this->postJson("/api/v1/sites/archived/{$f['site_id']}/restore")->assertOk();

        $this->assertNull(DB::table('sites')->where('id', $f['site_id'])->value('archived_at'));
        $this->assertNotNull(Site::query()->find($f['site_id']));

        $plan = $f['plan']->refresh();
        $this->assertSame(PpmPlanStatusEnum::ACTIVE, (int) $plan->status);
        $this->assertFalse((bool) $plan->paused_by_site_archive);
        $this->assertSame(PpmPlanStatusEnum::PAUSED, (int) $pausedBefore->refresh()->status, 'A plan paused by hand stays paused.');

        $order = $f['work_order']->refresh();
        $this->assertNull($order->on_hold_started_at);
        $this->assertFalse((bool) $order->frozen_by_site_archive);
        $this->assertSame(90, (int) $order->sla_frozen_minutes);
        $this->assertTrue($order->target_resolution_at->equalTo($targetBefore->addMinutes(90)), 'The deadline moves by the frozen time.');
    }

    public function test_deleting_an_archived_site_removes_everything_under_it_but_keeps_work_orders(): void
    {
        $f = $this->fixture();
        $member = $this->member($f['site_id']);

        Sanctum::actingAs($this->superAdmin());
        $this->deleteJson("/api/v1/sites/archived/{$f['site_id']}")->assertNotFound('Only an archived site can be deleted for good.');
        $this->deleteJson("/api/v1/sites/{$f['site_id']}")->assertOk();
        $this->deleteJson("/api/v1/sites/archived/{$f['site_id']}")->assertOk();

        $this->assertNotNull(DB::table('sites')->where('id', $f['site_id'])->value('deleted_at'));
        $this->assertSame(0, Asset::query()->where('site_id', $f['site_id'])->count());
        $this->assertSame(0, Building::query()->where('site_id', $f['site_id'])->count());
        $this->assertSame(0, PpmPlan::query()->where('site_id', $f['site_id'])->count());
        $this->assertSame(0, DB::table('site_memberships')->where('site_id', $f['site_id'])->count());
        $this->assertNull($member->refresh()->current_site_id);

        $this->assertTrue(WorkOrder::query()->whereKey($f['work_order']->id)->exists(), 'Work orders stay as history.');
        $this->getJson('/api/v1/sites/archived')->assertOk()->assertJsonMissing(['id' => $f['site_id']]);
    }

    public function test_generator_serves_only_active_and_under_maintenance_sites(): void
    {
        $cases = [
            SiteStatusEnum::ACTIVE => 1,
            SiteStatusEnum::UNDER_MAINTENANCE => 1,
            SiteStatusEnum::INACTIVE => 0,
            SiteStatusEnum::PENDING_ONBOARDING => 0,
        ];

        $plans = [];
        foreach (array_keys($cases) as $i => $status) {
            // P1-34: nothing new is added at an inactive site, so the site gets its status after
            // its plan and asset exist, as when a working site is deactivated.
            $siteId = $this->createSite($this->createCompany(), 'Site '.$status);
            $plans[$status] = $this->createPlanWithAsset($siteId, 'PPM-30'.$i);
            $this->coverPlanAssets($plans[$status]);
            DB::table('sites')->where('id', $siteId)->update(['status' => $status]);
        }

        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        foreach ($cases as $status => $expected) {
            $this->assertSame(
                $expected,
                WorkOrder::query()->where('ppm_plan_id', $plans[$status]->id)->count(),
                "Site status {$status}"
            );
        }
    }

    public function test_a_hard_delete_cannot_wipe_work_order_history(): void
    {
        $f = $this->fixture();

        try {
            DB::table('sites')->where('id', $f['site_id'])->delete();
            $this->fail('Hard-deleting a site with work orders must be refused.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('foreign key constraint', strtolower($e->getMessage()));
        }

        try {
            DB::table('users')->where('id', $f['work_order']->created_by)->delete();
            $this->fail('Hard-deleting the creator of a work order must be refused.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('foreign key constraint', strtolower($e->getMessage()));
        }

        $this->assertTrue(WorkOrder::query()->whereKey($f['work_order']->id)->exists());
    }

    public function test_a_company_with_live_sites_cannot_be_deleted(): void
    {
        $f = $this->fixture();
        Sanctum::actingAs($this->superAdmin());

        $this->deleteJson("/api/v1/companies/{$f['company_id']}")->assertUnprocessable();
        $this->assertNull(DB::table('companies')->where('id', $f['company_id'])->value('deleted_at'));

        $this->deleteJson("/api/v1/sites/{$f['site_id']}")->assertOk();
        $this->deleteJson("/api/v1/companies/{$f['company_id']}")->assertOk();
        $this->assertNotNull(DB::table('companies')->where('id', $f['company_id'])->value('deleted_at'));
    }

    // ---- fixtures -------------------------------------------------------

    private function fixture(): array
    {
        $companyId = $this->createCompany();
        $siteId = $this->createSite($companyId, 'Test Site');
        $plan = $this->createPlanWithAsset($siteId, 'PPM-1001');
        $buildingId = (int) Building::query()->where('site_id', $siteId)->value('id');
        $floorId = (int) DB::table('floors')->where('building_id', $buildingId)->value('id');

        $creator = User::factory()->create();
        $workOrder = WorkOrder::query()->create([
            'wo_number' => 'WO-2026-900',
            'description' => 'Leaking pipe',
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'site_id' => $siteId,
            'building_id' => $buildingId,
            'floor_id' => $floorId,
            'service_type' => 1,
            'priority' => 3,
            'status' => WorkOrderStatusEnum::ASSIGNED,
            'created_by' => $creator->id,
            'target_resolution_at' => now()->addHours(8),
        ]);

        return [
            'company_id' => $companyId,
            'site_id' => $siteId,
            'plan' => $plan,
            'work_order' => $workOrder,
        ];
    }

    private function createCompany(): int
    {
        return DB::table('companies')->insertGetId([
            'name' => 'Test Company '.uniqid(), 'type' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function createSite(int $companyId, string $name, int $status = SiteStatusEnum::ACTIVE): int
    {
        return DB::table('sites')->insertGetId([
            'company_id' => $companyId,
            'name' => json_encode(['en' => $name], JSON_THROW_ON_ERROR),
            'site_code' => strtoupper(substr(md5($name.uniqid()), 0, 5)),
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createPlan(int $siteId, string $number, int $status = PpmPlanStatusEnum::ACTIVE): PpmPlan
    {
        return PpmPlan::query()->create([
            'plan_number' => $number,
            'name' => ['en' => 'Plan '.$number],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => $status,
            'next_due' => now()->toDateString(),
            'site_id' => $siteId,
        ]);
    }

    private function createPlanWithAsset(int $siteId, string $number): PpmPlan
    {
        $now = now();
        $buildingId = DB::table('buildings')->insertGetId([
            'site_id' => $siteId, 'name' => json_encode(['en' => 'Building'], JSON_THROW_ON_ERROR),
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('floors')->insert([
            'building_id' => $buildingId, 'name' => json_encode(['en' => 'Floor 1'], JSON_THROW_ON_ERROR),
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $categoryId = DB::table('asset_categories')->insertGetId([
            'name' => json_encode(['en' => 'Cooling'], JSON_THROW_ON_ERROR), 'created_at' => $now, 'updated_at' => $now,
        ]);

        $plan = $this->createPlan($siteId, $number);
        $asset = Asset::query()->create([
            'serial_number' => 'AST-'.$number,
            'name' => ['en' => 'Chiller'],
            'category_id' => $categoryId,
            'site_id' => $siteId,
            'status' => 1,
        ]);
        $plan->assets()->attach($asset->id);

        return $plan;
    }

    private function member(int $siteId): User
    {
        $user = User::factory()->create(['current_site_id' => $siteId]);
        $user->assignRole(UserRoleEnum::TECHNICIAN);
        // Setting current_site_id already adds the membership; make sure it is there.
        DB::table('site_memberships')->updateOrInsert(
            ['user_id' => $user->id, 'site_id' => $siteId],
            ['is_primary' => false, 'created_at' => now(), 'updated_at' => now()],
        );

        return $user;
    }

    private function superAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRoleEnum::SUPER_ADMIN);

        return $admin;
    }
}
