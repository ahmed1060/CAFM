<?php

namespace Tests\Feature\Dashboard;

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
use App\Models\Company;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\UsesMaintenanceDepartment;
use Tests\TestCase;

class OpenPpmAssignDueTest extends TestCase
{
    use UsesMaintenanceDepartment;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array{site: Site, admin: User, technician: User, plan: PpmPlan}
     */
    private function createFixture(int $assignDueDays = 30): array
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create([
            'name' => 'Assign Due Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Assign Due Site', 'ar' => 'Assign Due Site'],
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
            'name' => ['en' => 'Quarterly Plan', 'ar' => 'خطة ربع سنوية'],
            'frequency' => FrequencyEnum::QUARTERLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
            'assign_due_days' => $assignDueDays,
        ]);

        return compact('site', 'admin', 'technician', 'plan');
    }

    private function createOpenPpm(Site $site, User $actor, PpmPlan $plan, array $overrides = []): WorkOrder
    {
        $dueDate = $overrides['ppm_due_date'] ?? '2026-01-01';
        $assignDueDays = $plan->assign_due_days;
        $assignmentExpiresAt = array_key_exists('assignment_expires_at', $overrides)
            ? $overrides['assignment_expires_at']
            : ($assignDueDays !== null
                ? Carbon::parse($dueDate)->addDays((int) $assignDueDays)->endOfDay()
                : null);

        return WorkOrder::query()->create(array_merge([
            'site_id' => $site->id,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => $dueDate,
            'assignment_expires_at' => $assignmentExpiresAt,
            'target_resolution_at' => $assignmentExpiresAt ?? Carbon::parse($dueDate)->endOfDay(),
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Open PPM assign due',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $actor->id,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::PPM,
        ], $overrides));
    }

    public function test_assign_allowed_inside_assign_due_window(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-15 10:00:00'));

        $fixture = $this->createFixture(30);
        Sanctum::actingAs($fixture['admin']);

        $wo = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);

        $this->assertTrue($wo->canAssignPpmTechnician());
        $this->assertSame('open', $wo->ppmScheduleStatus());

        $response = $this->postJson('/api/v1/work-orders/' . $wo->id . '/assign', [
            'assigned_to' => $fixture['technician']->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.can_assign', true)
            ->assertJsonPath('data.assigned_to', $fixture['technician']->id);
    }

    public function test_assign_blocked_after_assign_due_window_expires(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-01 00:00:01'));

        $fixture = $this->createFixture(30);
        Sanctum::actingAs($fixture['admin']);

        $wo = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);

        $this->assertTrue($wo->isPpmAssignmentExpired());
        $this->assertFalse($wo->canAssignPpmTechnician());
        $this->assertSame('expired', $wo->ppmScheduleStatus());

        $this->postJson('/api/v1/work-orders/' . $wo->id . '/assign', [
            'assigned_to' => $fixture['technician']->id,
        ])->assertStatus(422);

        $this->assertDatabaseHas('work_orders', [
            'id' => $wo->id,
            'assigned_to' => null,
            'status' => WorkOrderStatusEnum::SUBMITTED,
        ]);
    }

    public function test_open_ppm_detail_exposes_can_assign_false_when_expired(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-05 12:00:00'));

        $fixture = $this->createFixture(30);
        Sanctum::actingAs($fixture['admin']);

        $wo = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);

        $this->getJson('/api/v1/open-ppms/' . $wo->id)
            ->assertOk()
            ->assertJsonPath('data.can_assign', false)
            ->assertJsonPath('data.is_assignment_expired', true)
            ->assertJsonPath('data.schedule_status', 'expired');
    }

    public function test_bulk_assign_fails_with_assignment_expired_reason(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-01 00:00:01'));

        $fixture = $this->createFixture(30);
        Sanctum::actingAs($fixture['admin']);

        $expired = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);
        $open = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan'], [
            'ppm_due_date' => '2026-01-20',
            'assignment_expires_at' => Carbon::parse('2026-02-19')->endOfDay(),
            'target_resolution_at' => Carbon::parse('2026-02-19')->endOfDay(),
        ]);

        $response = $this->postJson('/api/v1/open-ppms/bulk', [
            'action' => 'assign',
            'ids' => [$expired->id, $open->id],
            'assigned_to' => $fixture['technician']->id,
        ]);

        $response->assertOk();

        $failedReasons = collect($response->json('failed'))->pluck('reason', 'id')->all();
        $this->assertSame('assignment_expired', $failedReasons[$expired->id]);
        $this->assertEqualsCanonicalizing([$open->id], $response->json('succeeded'));
    }

    public function test_null_assign_due_days_keeps_assign_available_after_open_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-15 10:00:00'));

        $fixture = $this->createFixture(30);
        $fixture['plan']->update(['assign_due_days' => null]);

        Sanctum::actingAs($fixture['admin']);

        $wo = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan'], [
            'ppm_due_date' => '2026-01-01',
            'assignment_expires_at' => null,
            'target_resolution_at' => Carbon::parse('2026-01-01')->endOfDay(),
        ]);

        $this->assertFalse($wo->isPpmAssignmentExpired());
        $this->assertTrue($wo->canAssignPpmTechnician());
        $this->assertSame('overdue', $wo->ppmScheduleStatus());

        $this->postJson('/api/v1/work-orders/' . $wo->id . '/assign', [
            'assigned_to' => $fixture['technician']->id,
        ])->assertOk();
    }
}
