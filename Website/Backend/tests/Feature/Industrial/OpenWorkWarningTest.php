<?php

namespace Tests\Feature\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\AssetStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Merge decision (owner, Dec 22): a new request on an Industrial machine with work In progress or
 * On hold shows a warning and the user chooses; Industrial machines under maintenance or offline
 * are accepted. Facility assets keep Phase 1's rule (Operational or Critical only, no warning).
 */
class OpenWorkWarningTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function order(Site $site, User $by, Asset $asset, int $status, array $attrs = []): WorkOrder
    {
        return WorkOrder::query()->create(array_merge([
            'site_id' => $site->id,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Open work',
            'status' => $status,
            'created_by' => $by->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'asset_id' => $asset->id,
        ], $attrs));
    }

    public function test_the_machine_picker_names_open_work_on_industrial_machines_only(): void
    {
        $site = $this->makeSite();
        $manager = $this->makeUser(UserRoleEnum::SITE_MANAGER, $site);
        $busy = $this->makeMachine($site);
        $paused = $this->makeMachine($site);
        $idle = $this->makeMachine($site);
        $facility = $this->makeAsset($site, ['asset_domain' => AssetDomainEnum::FACILITY, 'status' => AssetStatusEnum::OPERATIONAL]);

        $running = $this->order($site, $manager, $busy, WorkOrderStatusEnum::IN_PROGRESS);
        $this->order($site, $manager, $paused, WorkOrderStatusEnum::ON_HOLD, ['work_order_type' => WorkOrderTypeEnum::PPM]);
        $this->order($site, $manager, $idle, WorkOrderStatusEnum::CLOSED, ['completed_at' => now()]);
        $this->order($site, $manager, $facility, WorkOrderStatusEnum::IN_PROGRESS);

        Sanctum::actingAs($manager);
        $rows = collect($this->getJson('/api/v1/assets/options')->assertOk()->json('data'))->keyBy('id');

        $this->assertSame($running->id, $rows[$busy->id]['open_work_order']['id']);
        $this->assertSame(WorkOrderStatusEnum::IN_PROGRESS, $rows[$busy->id]['open_work_order']['status']);
        $this->assertSame(WorkOrderTypeEnum::PPM, $rows[$paused->id]['open_work_order']['work_order_type']);
        $this->assertNull($rows[$idle->id]['open_work_order']);
        $this->assertNull($rows[$facility->id]['open_work_order']);

        $this->getJson('/api/v1/assets/lookup?id='.$busy->id)
            ->assertOk()->assertJsonPath('data.open_work_order.id', $running->id);
    }

    public function test_an_industrial_machine_under_maintenance_or_offline_can_get_a_request(): void
    {
        $site = $this->makeSite();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SITE_MANAGER, $site));
        $payload = ['priority' => WorkOrderPriorityEnum::MEDIUM, 'description' => 'Belt slipping'];

        foreach ([AssetStatusEnum::UNDER_MAINTENANCE, AssetStatusEnum::OFFLINE] as $status) {
            $machine = $this->makeMachine($site);
            $machine->forceFill(['status' => $status])->saveQuietly();

            $this->postJson('/api/v1/corrective-work-orders', $payload + ['asset_id' => $machine->id])
                ->assertSuccessful();
            $this->assertSame($machine->id, (int) WorkOrder::query()->latest('id')->value('asset_id'));
        }
    }

    public function test_a_facility_asset_keeps_the_phase_1_status_rule(): void
    {
        $site = $this->makeSite();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SITE_MANAGER, $site));
        $payload = ['priority' => WorkOrderPriorityEnum::MEDIUM, 'description' => 'Leak'];

        $down = $this->makeAsset($site, ['asset_domain' => AssetDomainEnum::FACILITY, 'status' => AssetStatusEnum::UNDER_MAINTENANCE]);
        $this->postJson('/api/v1/corrective-work-orders', $payload + ['asset_id' => $down->id])
            ->assertStatus(422)->assertJsonValidationErrors('asset_id');

        $ok = $this->makeAsset($site, ['asset_domain' => AssetDomainEnum::FACILITY, 'status' => AssetStatusEnum::OPERATIONAL]);
        $this->postJson('/api/v1/corrective-work-orders', $payload + ['asset_id' => $ok->id])->assertSuccessful();
    }
}
