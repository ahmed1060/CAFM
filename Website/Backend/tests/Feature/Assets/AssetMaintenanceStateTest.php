<?php

namespace Tests\Feature\Assets;

use App\Enums\AssetStatusEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * CC-53 (decision P22): an asset's status and maintenance dates follow its work orders.
 */
class AssetMaintenanceStateTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function workOrder(Asset $asset, array $attrs = []): WorkOrder
    {
        $this->actor ??= User::factory()->create();

        return WorkOrder::query()->create(array_merge([
            'site_id' => $asset->site_id,
            'asset_id' => $asset->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Test work',
            'status' => WorkOrderStatusEnum::ASSIGNED,
            'created_by' => $this->actor->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ], $attrs));
    }

    private function ppm(Asset $asset, string $due, array $attrs = []): WorkOrder
    {
        return $this->workOrder($asset, array_merge([
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'ppm_due_date' => $due,
        ], $attrs));
    }

    private function makeSite(): Site
    {
        $company = Company::query()->create(['name' => 'Company', 'type' => CompanyTypeEnum::CORPORATION]);

        return Site::query()->create(['company_id' => $company->id, 'name' => ['en' => 'Site', 'ar' => 'موقع'], 'status' => SiteStatusEnum::ACTIVE]);
    }

    private function asset(Site $site, array $attrs = []): Asset
    {
        return Asset::query()->create(array_merge([
            'serial_number' => 'T-'.Str::random(8), 'name' => ['en' => 'Pump', 'ar' => 'مضخة'], 'site_id' => $site->id,
        ], $attrs));
    }

    public function test_work_in_progress_puts_the_asset_under_maintenance_and_closing_it_puts_it_back(): void
    {
        $asset = $this->asset($this->makeSite(), ['status' => AssetStatusEnum::OPERATIONAL]);
        $wo = $this->workOrder($asset);

        $this->assertSame(AssetStatusEnum::OPERATIONAL, (int) $asset->fresh()->status, 'assigned only: not yet');

        $wo->update(['status' => WorkOrderStatusEnum::IN_PROGRESS]);
        $this->assertSame(AssetStatusEnum::UNDER_MAINTENANCE, (int) $asset->fresh()->status);

        $wo->update(['status' => WorkOrderStatusEnum::ON_HOLD]);
        $this->assertSame(AssetStatusEnum::UNDER_MAINTENANCE, (int) $asset->fresh()->status, 'on hold still counts');

        $wo->update(['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now()]);
        $this->assertSame(AssetStatusEnum::OPERATIONAL, (int) $asset->fresh()->status);
    }

    public function test_it_stays_under_maintenance_while_another_work_order_is_active(): void
    {
        $asset = $this->asset($this->makeSite(), ['status' => AssetStatusEnum::OPERATIONAL]);
        $first = $this->workOrder($asset, ['status' => WorkOrderStatusEnum::IN_PROGRESS]);
        $this->workOrder($asset, ['status' => WorkOrderStatusEnum::IN_PROGRESS]);

        $first->update(['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now()]);

        $this->assertSame(AssetStatusEnum::UNDER_MAINTENANCE, (int) $asset->fresh()->status);
    }

    public function test_offline_and_critical_set_by_a_person_are_never_overwritten(): void
    {
        $site = $this->makeSite();
        foreach ([AssetStatusEnum::OFFLINE, AssetStatusEnum::CRITICAL] as $manual) {
            $asset = $this->asset($site, ['status' => $manual]);
            $wo = $this->workOrder($asset, ['status' => WorkOrderStatusEnum::IN_PROGRESS]);
            $this->assertSame($manual, (int) $asset->fresh()->status);

            $wo->update(['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now()]);
            $this->assertSame($manual, (int) $asset->fresh()->status);
        }
    }

    public function test_last_and_next_maintenance_come_from_ppm_work_orders(): void
    {
        $asset = $this->asset($this->makeSite(), [
            'last_maintenance_date' => '2025-01-01',
            'next_maintenance_date' => '2025-06-01',
        ]);

        $this->ppm($asset, '2026-11-01', ['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => '2026-11-03 10:00:00']);
        $this->ppm($asset, '2026-12-01', ['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => '2026-12-02 09:00:00']);
        $overdue = $this->ppm($asset, '2026-12-05');
        $this->ppm($asset, '2027-01-05');
        // A corrective is history, not scheduled maintenance.
        $this->workOrder($asset, ['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => '2026-12-10 09:00:00']);

        $asset->refresh();
        $this->assertSame('2026-12-02', $asset->last_maintenance_date->toDateString());
        $this->assertSame('2026-12-05', $asset->next_maintenance_date->toDateString(), 'an overdue open PPM shows');

        $overdue->update(['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => '2026-12-13 08:00:00']);
        $asset->refresh();
        $this->assertSame('2026-12-13', $asset->last_maintenance_date->toDateString());
        $this->assertSame('2027-01-05', $asset->next_maintenance_date->toDateString());
    }

    public function test_an_asset_without_ppm_keeps_its_typed_dates(): void
    {
        $asset = $this->asset($this->makeSite(), [
            'last_maintenance_date' => '2025-01-01',
            'next_maintenance_date' => '2025-06-01',
        ]);

        $this->workOrder($asset, ['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now()]);

        $asset->refresh();
        $this->assertSame('2025-01-01', $asset->last_maintenance_date->toDateString());
        $this->assertSame('2025-06-01', $asset->next_maintenance_date->toDateString());
    }

    public function test_moving_a_work_order_to_another_asset_refreshes_both(): void
    {
        $site = $this->makeSite();
        $a = $this->asset($site, ['status' => AssetStatusEnum::OPERATIONAL]);
        $b = $this->asset($site, ['status' => AssetStatusEnum::OPERATIONAL]);
        $wo = $this->workOrder($a, ['status' => WorkOrderStatusEnum::IN_PROGRESS]);

        $wo->update(['asset_id' => $b->id]);

        $this->assertSame(AssetStatusEnum::OPERATIONAL, (int) $a->fresh()->status);
        $this->assertSame(AssetStatusEnum::UNDER_MAINTENANCE, (int) $b->fresh()->status);
    }

    public function test_status_and_dates_from_work_orders_cannot_be_typed_by_hand(): void
    {
        $site = $this->makeSite();
        $user = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($user);

        // Under Maintenance can't be picked by hand.
        $this->postJson('/api/v1/assets', [
            'name' => ['en' => 'Pump', 'ar' => 'مضخة'], 'site_id' => $site->id, 'status' => AssetStatusEnum::UNDER_MAINTENANCE,
        ])
            ->assertStatus(422)->assertJsonValidationErrors('status');

        // It can't be cleared while work is in progress; Offline and Critical can still be set.
        $asset = $this->asset($site, ['status' => AssetStatusEnum::OPERATIONAL]);
        $this->workOrder($asset, ['status' => WorkOrderStatusEnum::IN_PROGRESS]);
        $this->putJson('/api/v1/assets/'.$asset->id, ['status' => AssetStatusEnum::OPERATIONAL])
            ->assertStatus(422)->assertJsonValidationErrors('status');
        $this->putJson('/api/v1/assets/'.$asset->id, ['status' => AssetStatusEnum::CRITICAL])->assertOk();

        // Once it has a PPM, its dates come from it.
        $this->ppm($asset, '2027-02-01');
        $this->putJson('/api/v1/assets/'.$asset->id, ['next_maintenance_date' => '2027-05-01'])
            ->assertStatus(422)->assertJsonValidationErrors('next_maintenance_date');
    }

    public function test_the_catch_up_command_fixes_existing_assets(): void
    {
        $asset = $this->asset($this->makeSite(), ['status' => AssetStatusEnum::OPERATIONAL]);
        WorkOrder::withoutEvents(fn () => $this->workOrder($asset, ['status' => WorkOrderStatusEnum::IN_PROGRESS]));
        $this->assertSame(AssetStatusEnum::OPERATIONAL, (int) $asset->fresh()->status, 'no observer: stale');

        $this->artisan('assets:refresh-maintenance-state')->assertSuccessful();

        $this->assertSame(AssetStatusEnum::UNDER_MAINTENANCE, (int) $asset->fresh()->status);
    }

    public function test_another_request_may_come_while_work_goes_on(): void
    {
        $site = $this->makeSite();
        $user = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $user->assignRole(UserRoleEnum::SITE_MANAGER);
        $user->assignedSites()->sync([$site->id]);
        Sanctum::actingAs($user);
        $request = fn (Asset $asset) => $this->postJson('/api/v1/corrective-work-orders', [
            'priority' => WorkOrderPriorityEnum::MEDIUM, 'description' => 'Leak', 'asset_id' => $asset->id,
        ]);

        $busy = $this->asset($site, ['status' => AssetStatusEnum::OPERATIONAL]);
        $this->workOrder($busy, ['status' => WorkOrderStatusEnum::IN_PROGRESS]);
        $this->assertSame(AssetStatusEnum::UNDER_MAINTENANCE, (int) $busy->fresh()->status);
        $request($busy)->assertSuccessful();

        $request($this->asset($site, ['status' => AssetStatusEnum::OFFLINE]))->assertStatus(422)->assertJsonValidationErrors('asset_id');
    }
}
