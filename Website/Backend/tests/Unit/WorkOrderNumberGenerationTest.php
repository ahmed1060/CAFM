<?php

namespace Tests\Unit;

use App\Enums\CompanyTypeEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkOrderNumberGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_next_wo_number_skips_soft_deleted_sequence(): void
    {
        Carbon::setTestNow('2026-06-30 12:00:00');

        $company = Company::query()->create([
            'name' => 'Test Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Main Site', 'ar' => 'Main Site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $user = User::factory()->create(['current_site_id' => $site->id]);

        WorkOrder::query()->create([
            'site_id' => $site->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'First',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $user->id,
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'wo_number' => 'WO-2026-001',
        ]);

        $deleted = WorkOrder::query()->create([
            'site_id' => $site->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'Deleted',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $user->id,
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'wo_number' => 'WO-2026-002',
        ]);
        $deleted->delete();

        $this->assertSame('WO-2026-003', WorkOrder::generateNextWoNumber());
    }
}
