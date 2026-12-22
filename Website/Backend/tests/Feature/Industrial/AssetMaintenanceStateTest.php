<?php

namespace Tests\Feature\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\AssetStatusEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * V7 / CAFM Industrial, S2 (CLS-09): an asset's status and maintenance dates follow its work orders.
 * Rules agreed by the owner on 2026-12-13 (Q1-Q3 in docs/v7/S2-machines-on-work-orders.md).
 */
class AssetMaintenanceStateTest extends TestCase
{
    use IndustrialTestHelpers;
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

    /**
     * Merge decision (owner, Dec 22): the automatic status and dates are for Industrial assets
     * only, so these rules are checked on machines.
     */
    private function machine(\App\Models\Site $site, array $attrs = []): Asset
    {
        return $this->makeAsset($site, array_merge([
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => IndustrialLevelEnum::MACHINE,
        ], $attrs));
    }

    public function test_a_facility_asset_keeps_its_manual_status_and_dates(): void
    {
        $asset = $this->makeAsset($this->makeSite(), [
            'asset_domain' => AssetDomainEnum::FACILITY,
            'status' => AssetStatusEnum::OPERATIONAL,
            'next_maintenance_date' => '2027-09-01',
        ]);

        $this->workOrder($asset, ['status' => WorkOrderStatusEnum::IN_PROGRESS]);
        $this->ppm($asset, '2027-02-01');
        app(\App\Services\Industrial\AssetMaintenanceState::class)->refresh($asset->id);

        $this->assertSame(AssetStatusEnum::OPERATIONAL, (int) $asset->fresh()->status);
        $this->assertSame('2027-09-01', $asset->fresh()->next_maintenance_date?->toDateString() ?? substr((string) $asset->fresh()->next_maintenance_date, 0, 10));
    }

    public function test_work_in_progress_puts_the_asset_under_maintenance_and_closing_it_puts_it_back(): void
    {
        $asset = $this->machine($this->makeSite(), ['status' => AssetStatusEnum::OPERATIONAL]);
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
        $asset = $this->machine($this->makeSite(), ['status' => AssetStatusEnum::OPERATIONAL]);
        $first = $this->workOrder($asset, ['status' => WorkOrderStatusEnum::IN_PROGRESS]);
        $this->workOrder($asset, ['status' => WorkOrderStatusEnum::IN_PROGRESS]);

        $first->update(['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now()]);

        $this->assertSame(AssetStatusEnum::UNDER_MAINTENANCE, (int) $asset->fresh()->status);
    }

    public function test_offline_and_critical_set_by_a_person_are_never_overwritten(): void
    {
        $site = $this->makeSite();
        foreach ([AssetStatusEnum::OFFLINE, AssetStatusEnum::CRITICAL] as $manual) {
            $asset = $this->machine($site, ['status' => $manual]);
            $wo = $this->workOrder($asset, ['status' => WorkOrderStatusEnum::IN_PROGRESS]);
            $this->assertSame($manual, (int) $asset->fresh()->status);

            $wo->update(['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now()]);
            $this->assertSame($manual, (int) $asset->fresh()->status);
        }
    }

    public function test_last_and_next_maintenance_come_from_ppm_work_orders(): void
    {
        $asset = $this->machine($this->makeSite(), [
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
        $asset = $this->machine($this->makeSite(), [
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
        $a = $this->machine($site, ['status' => AssetStatusEnum::OPERATIONAL]);
        $b = $this->machine($site, ['status' => AssetStatusEnum::OPERATIONAL]);
        $wo = $this->workOrder($a, ['status' => WorkOrderStatusEnum::IN_PROGRESS]);

        $wo->update(['asset_id' => $b->id]);

        $this->assertSame(AssetStatusEnum::OPERATIONAL, (int) $a->fresh()->status);
        $this->assertSame(AssetStatusEnum::UNDER_MAINTENANCE, (int) $b->fresh()->status);
    }

    public function test_status_and_dates_from_work_orders_cannot_be_typed_by_hand(): void
    {
        $site = $this->makeSite();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        // Under Maintenance can't be picked by hand.
        $this->postJson('/api/v1/assets', $this->payload(['status' => AssetStatusEnum::UNDER_MAINTENANCE, 'asset_domain' => AssetDomainEnum::INDUSTRIAL, 'industrial_level' => IndustrialLevelEnum::MACHINE]))
            ->assertStatus(422)->assertJsonValidationErrors('status');

        // It can't be cleared while work is in progress; Offline and Critical can still be set.
        $asset = $this->machine($site, ['status' => AssetStatusEnum::OPERATIONAL]);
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
        $asset = $this->machine($this->makeSite(), ['status' => AssetStatusEnum::OPERATIONAL]);
        WorkOrder::withoutEvents(fn () => $this->workOrder($asset, ['status' => WorkOrderStatusEnum::IN_PROGRESS]));
        $this->assertSame(AssetStatusEnum::OPERATIONAL, (int) $asset->fresh()->status, 'no observer: stale');

        $this->artisan('assets:refresh-maintenance-state')->assertSuccessful();

        $this->assertSame(AssetStatusEnum::UNDER_MAINTENANCE, (int) $asset->fresh()->status);
    }
}
