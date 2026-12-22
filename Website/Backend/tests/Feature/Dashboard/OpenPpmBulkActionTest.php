<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PermissionEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Company;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\UsesMaintenanceDepartment;
use Tests\TestCase;

class OpenPpmBulkActionTest extends TestCase
{
    use UsesMaintenanceDepartment;
    use RefreshDatabase;

    /**
     * @return array{site: Site, admin: User, technician: User, plan: PpmPlan}
     */
    private function createFixture(): array
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create([
            'name' => 'Bulk Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Bulk Site', 'ar' => 'Bulk Site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $admin = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        $this->putInMaintenance($site, $admin);
        $admin->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        $technician = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $technician->assignRole(UserRoleEnum::TECHNICIAN);
        $this->putInMaintenance($site, $technician);
        $technician->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-' . Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'Plan'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
        ]);

        return compact('site', 'admin', 'technician', 'plan');
    }

    private function createOpenPpm(Site $site, User $actor, PpmPlan $plan, array $overrides = []): WorkOrder
    {
        return WorkOrder::query()->create(array_merge([
            'site_id' => $site->id,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => now()->toDateString(),
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Open PPM',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $actor->id,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::PPM,
        ], $overrides));
    }

    public function test_bulk_assignment_validates_the_technician_for_each_order_site(): void
    {
        $fixture = $this->createFixture();
        $actor = $fixture['admin'];
        $actor->syncRoles([UserRoleEnum::SUPER_ADMIN]);
        Sanctum::actingAs($actor);

        $otherCompany = Company::query()->create([
            'name' => 'Other Test Company',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);
        $otherSite = Site::query()->create([
            'company_id' => $otherCompany->id,
            'name' => ['en' => 'Other site', 'ar' => 'Other site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $otherPlan = $fixture['plan']->replicate();
        $otherPlan->fill(['plan_number' => 'OTHER-BULK-PLAN', 'site_id' => $otherSite->id, 'department_id' => null])->save();

        $local = $this->createOpenPpm($fixture['site'], $actor, $fixture['plan']);
        $remote = $this->createOpenPpm($otherSite, $actor, $otherPlan);
        $payload = ['assigned_to' => $fixture['technician']->id];

        $this->postJson("/api/v1/work-orders/{$remote->id}/assign", $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('assigned_to');

        $this->postJson('/api/v1/open-ppms/bulk', $payload + [
            'action' => 'assign',
            'ids' => [$local->id, $remote->id],
        ])->assertOk()
            ->assertJsonPath('succeeded', [$local->id])
            ->assertJsonPath('failed', [['id' => $remote->id, 'reason' => 'invalid_technician']]);

        $this->assertNull($remote->refresh()->assigned_to);
    }

    public function test_bulk_assign_open_ppms_to_technician(): void
    {
        $fixture = $this->createFixture();
        Sanctum::actingAs($fixture['admin']);

        $wo1 = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);
        $wo2 = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);
        $closed = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan'], [
            'status' => WorkOrderStatusEnum::CLOSED,
            'completed_at' => now(),
        ]);

        $response = $this->postJson('/api/v1/open-ppms/bulk', [
            'action' => 'assign',
            'ids' => [$wo1->id, $wo2->id, $closed->id, 999999],
            'assigned_to' => $fixture['technician']->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('action', 'assign')
            ->assertJsonPath('message', 'Bulk action completed');

        $succeeded = $response->json('succeeded');
        $this->assertEqualsCanonicalizing([$wo1->id, $wo2->id], $succeeded);

        $failedReasons = collect($response->json('failed'))->pluck('reason', 'id')->all();
        $this->assertSame('already_completed', $failedReasons[$closed->id]);
        $this->assertSame('not_found', $failedReasons[999999]);

        $this->assertDatabaseHas('work_orders', [
            'id' => $wo1->id,
            'assigned_to' => $fixture['technician']->id,
            'status' => WorkOrderStatusEnum::ASSIGNED,
        ]);
        $this->assertDatabaseHas('work_orders', [
            'id' => $wo2->id,
            'assigned_to' => $fixture['technician']->id,
            'status' => WorkOrderStatusEnum::ASSIGNED,
        ]);
    }

    public function test_bulk_delete_open_ppms(): void
    {
        $fixture = $this->createFixture();
        // The default admin role no longer includes work_orders.delete (aligned with production roles,
        // 2026-11-26). This test covers bulk delete itself, so grant it explicitly.
        $fixture['admin']->givePermissionTo(PermissionEnum::WORK_ORDERS_DELETE);
        Sanctum::actingAs($fixture['admin']);

        $wo1 = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);
        $wo2 = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);

        $response = $this->postJson('/api/v1/open-ppms/bulk', [
            'action' => 'delete',
            'ids' => [$wo1->id, $wo2->id],
        ]);

        $response->assertOk()
            ->assertJsonPath('action', 'delete')
            ->assertJsonPath('succeeded', [$wo1->id, $wo2->id])
            ->assertJsonPath('failed', []);

        $this->assertSoftDeleted('work_orders', ['id' => $wo1->id]);
        $this->assertSoftDeleted('work_orders', ['id' => $wo2->id]);
    }

    public function test_bulk_assign_requires_assigned_to(): void
    {
        $fixture = $this->createFixture();
        Sanctum::actingAs($fixture['admin']);

        $wo = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);

        $this->postJson('/api/v1/open-ppms/bulk', [
            'action' => 'assign',
            'ids' => [$wo->id],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['assigned_to']);
    }
}
