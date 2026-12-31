<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SparePartClassEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Exports\OpenPpmDataExport;
use App\Models\Company;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Support\OpenPpmExportQuery;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Concerns\UsesMaintenanceDepartment;
use Tests\TestCase;
use ZipArchive;

class OpenPpmSparePartFilterTest extends TestCase
{
    use UsesMaintenanceDepartment;
    use RefreshDatabase;

    /**
     * @return array{site: Site, admin: User, plan: PpmPlan}
     */
    private function createFixture(): array
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create([
            'name' => 'Spare Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Main', 'ar' => 'Main'],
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

        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-' . Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'Plan'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
        ]);

        return compact('site', 'admin', 'plan');
    }

    private function createOpenPpm(Site $site, User $actor, PpmPlan $plan): WorkOrder
    {
        return WorkOrder::query()->create([
            'site_id' => $site->id,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => now()->toDateString(),
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Open PPM',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $actor->id,
            'wo_number' => 'WO-' . Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::PPM,
        ]);
    }

    public function test_filter_with_and_without_spare_parts(): void
    {
        $fixture = $this->createFixture();
        Sanctum::actingAs($fixture['admin']);

        $withParts = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);
        $withoutParts = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);

        // V7 S3: spare parts live in work_order_parts.
        WorkOrderPart::query()->create([
            'work_order_id' => $withParts->id,
            'description' => 'Filter cartridge',
            'quantity' => 2,
            'quantity_used' => 2,
            'status' => \App\Enums\WorkOrderPartStatusEnum::USED,
            'po_number' => 'PO-1',
        ]);

        $withResponse = $this->getJson('/api/v1/open-ppms?spare_part_class=' . SparePartClassEnum::WITH);
        $withResponse->assertOk();
        $withIds = collect($withResponse->json('data'))->pluck('id')->all();
        $this->assertContains($withParts->id, $withIds);
        $this->assertNotContains($withoutParts->id, $withIds);

        $withoutResponse = $this->getJson('/api/v1/open-ppms?spare_part_class=' . SparePartClassEnum::WITHOUT);
        $withoutResponse->assertOk();
        $withoutIds = collect($withoutResponse->json('data'))->pluck('id')->all();
        $this->assertContains($withoutParts->id, $withoutIds);
        $this->assertNotContains($withParts->id, $withoutIds);
    }

    public function test_export_with_spare_parts_includes_spare_parts_sheet(): void
    {
        $fixture = $this->createFixture();
        Sanctum::actingAs($fixture['admin']);

        $withParts = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan']);
        // V7 S3: spare parts live in work_order_parts.
        WorkOrderPart::query()->create([
            'work_order_id' => $withParts->id,
            'description' => 'Bearing kit',
            'quantity' => 3,
            'quantity_used' => 3,
            'status' => \App\Enums\WorkOrderPartStatusEnum::USED,
            'po_number' => 'PO-99',
        ]);

        $response = $this->get('/api/v1/open-ppms/export?spare_part_class=' . SparePartClassEnum::WITH);
        $response->assertOk();
        $this->assertInstanceOf(StreamedResponse::class, $response->baseResponse);

        // The download clears every output buffer and writes to php://output, so it
        // can't be captured here. Build the same workbook into a file instead.
        $temp = storage_path('app/temp/open_ppm_export_test_' . uniqid() . '.xlsx');
        if (! is_dir(dirname($temp))) {
            mkdir(dirname($temp), 0755, true);
        }
        $options = ['spare_part_class' => SparePartClassEnum::WITH];
        $out = fopen($temp, 'wb');
        app(OpenPpmDataExport::class)->buildFromQuery(OpenPpmExportQuery::build($fixture['admin'], $options), 300, $options, $out);
        if (is_resource($out)) {
            fclose($out);
        }

        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($temp) === true);
            $sheetNamesXml = $zip->getFromName('xl/workbook.xml');
            $zip->close();

            $this->assertIsString($sheetNamesXml);
            $this->assertStringContainsString('Open PPMs', $sheetNamesXml);
            $this->assertStringContainsString('Spare Parts', $sheetNamesXml);
        } finally {
            @unlink($temp);
        }
    }
}
