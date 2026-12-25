<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AssetStatusEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Department;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardCardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_cards_return_expected_soft_hard_and_kpi_counts(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->makeSite();
        $super = $this->makeSuperAdmin($site);
        Sanctum::actingAs($super);

        $softPlan = $this->makePpmPlan($site, ServiceClassEnum::SOFT);
        $hardPlan = $this->makePpmPlan($site, ServiceClassEnum::HARD);
        $nullPlan = $this->makePpmPlan($site, null);

        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'ppm_plan_id' => $softPlan->id,
            'status' => WorkOrderStatusEnum::SUBMITTED,
        ]);
        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'ppm_plan_id' => $hardPlan->id,
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
        ]);
        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'ppm_plan_id' => $nullPlan->id,
            'status' => WorkOrderStatusEnum::SUBMITTED,
        ]);

        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'status' => WorkOrderStatusEnum::SUBMITTED,
        ]);
        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'target_resolution_at' => now()->subDay(),
        ]);

        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'status' => WorkOrderStatusEnum::CLOSED,
            'completed_at' => now()->subHour(),
        ]);
        // Finished but waiting for review: still open, not completed.
        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'status' => WorkOrderStatusEnum::PENDING_REVIEW,
            'completed_at' => now()->subHour(),
        ]);

        Asset::query()->create([
            'serial_number' => 'ASSET-ACTIVE',
            'name' => ['en' => 'Asset Active', 'ar' => 'Asset Active'],
            'site_id' => $site->id,
            'status' => 1,
            'service_class' => null,
        ]);
        Asset::query()->create([
            'serial_number' => 'ASSET-OFFLINE',
            'name' => ['en' => 'Asset Offline', 'ar' => 'Asset Offline'],
            'site_id' => $site->id,
            'status' => AssetStatusEnum::OFFLINE,
            'service_class' => ServiceClassEnum::HARD,
        ]);

        $this->getJson('/api/v1/reports/dashboard')
            ->assertOk()
            ->assertJsonPath('cards.soft_services_ppm.count', 1)
            // The plan with no service takes its department's: Maintenance is Hard.
            ->assertJsonPath('cards.hard_services_ppm.count', 2)
            ->assertJsonPath('cards.open_corrective.count', 3)
            ->assertJsonPath('cards.completed_corrective.count', 1)
            ->assertJsonPath('cards.completed_ppm.count', 0)
            ->assertJsonPath('cards.corrective_sla_breaches.count', 1)
            ->assertJsonPath('cards.ppm_sla_breaches.count', 0)
            ->assertJsonPath('cards.active_assets.count', 1)
            ->assertJsonPath('kpis.open_ppms_pending', 3)
            ->assertJsonPath('filters.applied.date_preset', 'month')
            ->assertJsonPath('filters.applied.custom_override', false);

        // The card's list holds the same rows as its number.
        $this->getJson('/api/v1/reports/dashboard/cards/completed_corrective/details')
            ->assertOk()
            ->assertJsonCount(1, 'details.data')
            ->assertJsonPath('details.data.0.status', WorkOrderStatusEnum::CLOSED);
    }

    public function test_a_plan_with_no_service_takes_its_departments_and_the_total_counts_every_open_ppm(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->makeSite();
        $super = $this->makeSuperAdmin($site);
        Sanctum::actingAs($super);

        $department = fn (string $name, ?int $class) => Department::query()->create([
            'company_id' => $site->company_id,
            'name' => ['en' => $name, 'ar' => $name],
            'service_class' => $class,
            'active' => true,
        ])->id;

        $numbers = [];
        foreach (['soft' => ServiceClassEnum::SOFT, 'hard' => ServiceClassEnum::HARD, 'none' => null] as $name => $class) {
            $plan = $this->makePpmPlan($site, null);
            $plan->update(['department_id' => $department($name, $class)]);
            $numbers[$name] = $this->makeWorkOrder($super, $site, [
                'work_order_type' => WorkOrderTypeEnum::PPM,
                'ppm_plan_id' => $plan->id,
                'department_id' => $plan->department_id,
            ])->id;
        }
        // The plan's own service comes before its department's.
        $own = $this->makePpmPlan($site, ServiceClassEnum::SOFT);
        $own->update(['department_id' => $department('hard 2', ServiceClassEnum::HARD)]);
        $numbers['own'] = $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'ppm_plan_id' => $own->id,
            'department_id' => $own->department_id,
        ])->id;

        $this->getJson('/api/v1/reports/dashboard')
            ->assertOk()
            ->assertJsonPath('cards.soft_services_ppm.count', 2)
            ->assertJsonPath('cards.hard_services_ppm.count', 1)
            ->assertJsonPath('kpis.open_ppms_pending', 4);

        $ids = fn (string $query) => collect($this->getJson('/api/v1/open-ppms?'.$query)->assertOk()->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$numbers['soft'], $numbers['own']], $ids('service_class=soft'));
        $this->assertEqualsCanonicalizing([$numbers['hard']], $ids('service_class=hard'));

        $labels = collect($this->getJson('/api/v1/open-ppms')->json('data'))->pluck('service_class', 'id')->all();
        $this->assertSame(ServiceClassEnum::HARD, $labels[$numbers['hard']]);
        $this->assertNull($labels[$numbers['none']]);
    }

    public function test_dashboard_cards_support_custom_date_override(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->makeSite();
        $super = $this->makeSuperAdmin($site);
        Sanctum::actingAs($super);

        $today = now()->startOfDay();

        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'status' => WorkOrderStatusEnum::CLOSED,
            'completed_at' => $today->copy()->addHours(2),
        ]);
        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'status' => WorkOrderStatusEnum::CLOSED,
            'completed_at' => $today->copy()->subDays(40),
        ]);

        $this->getJson('/api/v1/reports/dashboard?date_preset=year&start_date=' . $today->toDateString() . '&end_date=' . $today->toDateString())
            ->assertOk()
            ->assertJsonPath('cards.completed_corrective.count', 1)
            ->assertJsonPath('filters.applied.custom_override', true)
            ->assertJsonPath('filters.applied.start_date', $today->toDateString())
            ->assertJsonPath('filters.applied.end_date', $today->toDateString());
    }

    public function test_dashboard_card_details_split_soft_and_hard_and_keep_nullable_keys(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->makeSite();
        $super = $this->makeSuperAdmin($site);
        Sanctum::actingAs($super);

        $softPlan = $this->makePpmPlan($site, ServiceClassEnum::SOFT);
        $hardPlan = $this->makePpmPlan($site, ServiceClassEnum::HARD);
        $nullPlan = $this->makePpmPlan($site, null);

        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'ppm_plan_id' => $softPlan->id,
            'status' => WorkOrderStatusEnum::SUBMITTED,
        ]);
        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'ppm_plan_id' => $hardPlan->id,
            'status' => WorkOrderStatusEnum::SUBMITTED,
        ]);
        $this->makeWorkOrder($super, $site, [
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'ppm_plan_id' => $nullPlan->id,
            'status' => WorkOrderStatusEnum::SUBMITTED,
        ]);

        Asset::query()->create([
            'serial_number' => 'ASSET-NULL-CLASS',
            'name' => ['en' => 'Asset Null Class', 'ar' => 'Asset Null Class'],
            'site_id' => $site->id,
            'status' => 1,
            'service_class' => null,
        ]);

        $this->getJson('/api/v1/reports/dashboard/cards/soft_services_ppm/details?page=1')
            ->assertOk()
            ->assertJsonPath('details.data.0.service_class', ServiceClassEnum::SOFT);

        $this->getJson('/api/v1/reports/dashboard/cards/hard_services_ppm/details?page=1')
            ->assertOk()
            ->assertJsonPath('details.data.0.service_class', ServiceClassEnum::HARD);

        $this->getJson('/api/v1/reports/dashboard/cards/active_assets/details?page=1')
            ->assertOk()
            ->assertJsonPath('details.data.0.service_class', null);
    }

    public function test_dashboard_card_details_enforce_scope_rules_for_non_admin_filters(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create([
            'name' => 'Scope Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $siteA = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $siteB = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site B', 'ar' => 'Site B'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $supervisor = User::factory()->create([
            'current_site_id' => $siteA->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $supervisor->assignRole(UserRoleEnum::SUPERVISOR);
        Sanctum::actingAs($supervisor);

        $this->getJson('/api/v1/reports/dashboard/cards/active_assets/details')
            ->assertOk();

        $this->getJson('/api/v1/reports/dashboard/cards/active_assets/details?site_id=' . $siteB->id)
            ->assertForbidden();
    }

    private function makeSite(): Site
    {
        $company = Company::query()->create([
            'name' => 'Test Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Main Site', 'ar' => 'Main Site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function makeSuperAdmin(Site $site): User
    {
        $user = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);

        return $user;
    }

    private function makePpmPlan(Site $site, ?int $serviceClass): PpmPlan
    {
        return PpmPlan::query()->create([
            'plan_number' => 'PPM-' . strtoupper(bin2hex(random_bytes(4))),
            'name' => ['en' => 'Plan', 'ar' => 'Plan'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
            'service_class' => $serviceClass,
        ]);
    }

    /**
     * @param  array<string,mixed>  $overrides
     */
    private function makeWorkOrder(User $actor, Site $site, array $overrides = []): WorkOrder
    {
        $defaults = [
            'site_id' => $site->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'maintenance_category' => null,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'Test work order',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $actor->id,
            'reported_by' => null,
            'assigned_to' => null,
            'asset_id' => null,
            'wo_number' => 'WO-' . strtoupper(bin2hex(random_bytes(5))),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];

        return WorkOrder::query()->create(array_merge($defaults, $overrides));
    }
}
