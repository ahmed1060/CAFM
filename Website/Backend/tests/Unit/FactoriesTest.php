<?php

namespace Tests\Unit;

use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Checklist;
use App\Models\Department;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\Unit;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * P1-36 (TEST-07, DB-14): the model factories build rows that the database and the
 * tenant rules accept, so tests can start from them.
 */
class FactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_unit_sits_in_one_consistent_place(): void
    {
        $unit = Unit::factory()->create();

        $this->assertSame($unit->floor->building_id, $unit->building_id);
        $this->assertSame($unit->building->site_id, $unit->site_id);
    }

    public function test_a_corrective_order_gets_a_department_of_its_own_company(): void
    {
        $order = WorkOrder::factory()->create();

        $this->assertSame(WorkOrderTypeEnum::CORRECTIVE, (int) $order->work_order_type);
        $this->assertSame($order->site->company_id, Department::query()->findOrFail($order->department_id)->company_id);
        $this->assertNotNull($order->created_by);
    }

    public function test_a_ppm_order_belongs_to_a_plan_and_asset_on_its_site(): void
    {
        $order = WorkOrder::factory()->ppm()->create();

        $this->assertSame(WorkOrderTypeEnum::PPM, (int) $order->work_order_type);
        $this->assertSame($order->site_id, PpmPlan::query()->findOrFail($order->ppm_plan_id)->site_id);
        $this->assertSame($order->site_id, Asset::query()->findOrFail($order->asset_id)->site_id);
    }

    public function test_many_rows_can_be_made_without_clashing(): void
    {
        WorkOrder::factory()->count(5)->create();
        WorkOrder::factory()->ppm()->count(3)->create();
        MaintenanceTask::factory()->count(3)->for(Checklist::factory())->create();

        $this->assertSame(8, WorkOrder::query()->count());
        $this->assertSame(3, MaintenanceTask::query()->count());
    }
}
