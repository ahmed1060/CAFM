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
use App\Support\PpmDueWindow;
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

    public function test_assign_blocked_after_the_window_when_the_company_locks_late_ppms(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-01 00:00:01'));

        $fixture = $this->createFixture(30);
        $fixture['site']->company->update(['lock_late_ppm_assignment' => true]);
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
        $fixture['site']->company->update(['lock_late_ppm_assignment' => true]);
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
        $fixture['site']->company->update(['lock_late_ppm_assignment' => true]);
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

    /** The default: a late PPM is overdue, and a technician can still be assigned. */
    public function test_late_ppm_stays_assignable_when_the_company_does_not_lock(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-05 12:00:00'));

        $fixture = $this->createFixture(30);
        Sanctum::actingAs($fixture['admin']);

        $first = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);
        $second = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);

        $this->getJson('/api/v1/open-ppms/'.$first->id)
            ->assertOk()
            ->assertJsonPath('data.can_assign', true)
            ->assertJsonPath('data.is_assignment_expired', false)
            ->assertJsonPath('data.is_overdue', true)
            ->assertJsonPath('data.schedule_status', 'overdue');

        $this->postJson('/api/v1/work-orders/'.$first->id.'/assign', [
            'assigned_to' => $fixture['technician']->id,
        ])->assertOk();

        $this->postJson('/api/v1/open-ppms/bulk', [
            'action' => 'assign',
            'ids' => [$second->id],
            'assigned_to' => $fixture['technician']->id,
        ])->assertOk()->assertJsonPath('succeeded', [$second->id]);
    }

    /** The list reads the setting without showing the company's own details to its readers. */
    public function test_list_reads_the_lock_without_returning_the_company(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-05 12:00:00'));

        $fixture = $this->createFixture(30);
        $fixture['site']->company->update(['lock_late_ppm_assignment' => true]);
        Sanctum::actingAs($fixture['admin']);
        $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);

        $row = $this->getJson('/api/v1/open-ppms')->assertOk()->json('data.0');

        $this->assertFalse($row['can_assign']);
        $this->assertSame('expired', $row['schedule_status']);
        $this->assertArrayNotHasKey('company', $row['site']);
    }

    /**
     * No days on the plan means the due day itself. The record, the list filter, the export's rule
     * and the counts all change on the same minute.
     */
    public function test_ppm_without_days_is_on_time_on_its_due_day_and_overdue_the_day_after(): void
    {
        $fixture = $this->createFixture(30);
        Sanctum::actingAs($fixture['admin']);
        $noDays = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan'], [
            'ppm_due_date' => '2026-01-10',
            'assignment_expires_at' => null,
        ]);
        $withDays = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan'], [
            'ppm_due_date' => '2026-01-10',
            'assignment_expires_at' => PpmDueWindow::deadline('2026-01-10', 3),
        ]);

        $moments = [
            '2026-01-10 00:30:00' => [],
            '2026-01-10 23:59:00' => [],
            '2026-01-11 00:01:00' => [],
            '2026-01-11 00:01:01' => [$noDays->id],
            '2026-01-13 00:01:00' => [$noDays->id],
            '2026-01-13 00:01:01' => [$noDays->id, $withDays->id],
        ];

        foreach ($moments as $moment => $late) {
            Carbon::setTestNow(Carbon::parse($moment));

            $this->assertSame(in_array($noDays->id, $late, true), $noDays->isPpmScheduleOverdue(), $moment);
            $this->assertSame(in_array($withDays->id, $late, true), $withDays->isPpmScheduleOverdue(), $moment);
            $this->assertEqualsCanonicalizing($late, WorkOrder::query()->pastPpmDeadline()->pluck('id')->all(), $moment);
        }
    }

    public function test_due_days_can_not_be_longer_than_the_cycle(): void
    {
        $fixture = $this->createFixture(30);
        $fixture['admin']->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($fixture['admin']);
        $url = '/api/v1/ppm-plans/'.$fixture['plan']->id;

        // Quarterly on the saved plan: 90 at most.
        $this->putJson($url, ['assign_due_days' => 90])->assertOk();
        $this->putJson($url, ['assign_due_days' => 91])->assertStatus(422)->assertJsonValidationErrors('assign_due_days');
        // The frequency sent with it counts, not the saved one.
        $this->putJson($url, ['frequency' => FrequencyEnum::WEEKLY, 'assign_due_days' => 8])
            ->assertStatus(422)->assertJsonValidationErrors('assign_due_days');
        $this->putJson($url, ['assign_due_days' => 0])->assertStatus(422)->assertJsonValidationErrors('assign_due_days');
        $this->putJson($url, ['assign_due_days' => null])->assertOk();

        $this->assertNull($fixture['plan']->fresh()->assign_due_days);
    }

    /** A shorter cycle on its own can't leave the plan with more days than the cycle has. */
    public function test_changing_only_the_frequency_checks_the_saved_days(): void
    {
        $fixture = $this->createFixture(30);
        $fixture['admin']->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($fixture['admin']);
        $url = '/api/v1/ppm-plans/'.$fixture['plan']->id;

        $this->putJson($url, ['frequency' => FrequencyEnum::WEEKLY, 'start_date' => '2026-02-01'])
            ->assertStatus(422)->assertJsonValidationErrors('assign_due_days');
        $this->putJson($url, ['frequency' => FrequencyEnum::MONTHLY, 'start_date' => '2026-02-01'])->assertOk();
    }

    public function test_company_setting_is_off_by_default_and_can_be_switched(): void
    {
        $fixture = $this->createFixture(30);
        $fixture['admin']->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($fixture['admin']);
        $url = '/api/v1/companies/'.$fixture['site']->company_id;

        $this->getJson($url)->assertOk()->assertJsonPath('data.lock_late_ppm_assignment', false);
        $this->putJson($url, ['lock_late_ppm_assignment' => true])
            ->assertOk()->assertJsonPath('data.lock_late_ppm_assignment', true);

        Sanctum::actingAs($fixture['technician']);
        $this->putJson($url, ['lock_late_ppm_assignment' => false])->assertForbidden();
        $this->assertTrue((bool) $fixture['site']->company->fresh()->lock_late_ppm_assignment);
    }

    /** Open orders get their whole due day; finished ones and moved deadlines stay as they were. */
    public function test_migration_moves_only_open_orders_without_days(): void
    {
        $fixture = $this->createFixture(30);
        $old = ['ppm_due_date' => '2026-01-10', 'assignment_expires_at' => null, 'target_resolution_at' => '2026-01-10 00:01:00'];
        $make = fn (array $more = []) => $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan'], array_merge($old, $more));
        $open = $make();
        $closed = $make(['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => '2026-01-09 10:00:00']);
        $moved = $make(['target_resolution_at' => '2026-01-10 05:00:00']);
        $target = fn (WorkOrder $order) => $order->fresh()->target_resolution_at->toDateTimeString();

        $migration = require database_path('migrations/2026_12_24_100100_give_open_ppms_their_whole_due_day.php');
        $migration->up();

        $this->assertSame('2026-01-11 00:01:00', $target($open));
        $this->assertSame('2026-01-10 00:01:00', $target($closed));
        $this->assertSame('2026-01-10 05:00:00', $target($moved));

        $migration->down();
        $this->assertSame('2026-01-10 00:01:00', $target($open));
    }
}
