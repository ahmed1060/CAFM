<?php

namespace Tests\Feature\Imports;

use App\Enums\CompanyTypeEnum;
use App\Enums\ImportBatchType;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Company;
use App\Models\ImportBatch;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkPermit;
use App\Services\ImportBatchRunner;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class WorkPermitTaskTemplateImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_admin_imports_tasks_only_for_permits_on_accessible_sites(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->createSite();
        $otherSite = $this->createSite();
        $permit = $this->createPermit($site, 'SCL-101');
        $otherPermit = $this->createPermit($otherSite, 'SCL-202');

        $admin = User::factory()->create([
            'company_id' => $site->company_id,
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $admin->assignRole(UserRoleEnum::ADMIN);

        $path = $this->buildSpreadsheet([
            [$permit->id, null, 'Isolate power', 'عزل الكهرباء', null, 1, 1],
            [$otherPermit->id, null, 'Other company task', 'مهمة شركة أخرى', null, 1, 1],
        ]);

        try {
            $result = $this->runImport($admin, $path);

            $this->assertCount(1, $result['created'], json_encode($result['errors']));
            $this->assertSame([3], array_column($result['errors'], 'row'));
            $this->assertDatabaseHas('work_permit_tasks', ['work_permit_id' => $permit->id]);
            $this->assertDatabaseMissing('work_permit_tasks', ['work_permit_id' => $otherPermit->id]);
        } finally {
            @unlink($path);
        }
    }

    public function test_super_admin_imports_tasks_for_any_active_permit(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permit = $this->createPermit($this->createSite(), 'SCL-303');
        $deletedPermit = $this->createPermit($this->createSite(), 'SCL-404');
        $deletedPermit->delete();

        $superAdmin = User::factory()->create(['status' => UserStatusEnum::ACTIVE]);
        $superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);

        $path = $this->buildSpreadsheet([
            [$permit->id, null, 'Check gas levels', 'فحص مستوى الغاز', null, 0, null],
            [$deletedPermit->id, null, 'Deleted permit task', 'مهمة تصريح محذوف', null, 0, null],
        ]);

        try {
            $result = $this->runImport($superAdmin, $path);

            $this->assertCount(1, $result['created'], json_encode($result['errors']));
            $this->assertSame([3], array_column($result['errors'], 'row'));
            $this->assertDatabaseHas('work_permit_tasks', ['work_permit_id' => $permit->id, 'order' => 1]);
        } finally {
            @unlink($path);
        }
    }

    /**
     * @return array{created: array, errors: array}
     */
    private function runImport(User $actor, string $path): array
    {
        $batch = new ImportBatch(['user_id' => $actor->id, 'type' => ImportBatchType::WORK_PERMIT_TASKS]);

        return app(ImportBatchRunner::class)->runBatchChunk($batch, $path, 2, 3);
    }

    private function createSite(): Site
    {
        $company = Company::query()->create([
            'name' => fake()->unique()->company(),
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => 'Test site',
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function createPermit(Site $site, string $number): WorkPermit
    {
        return WorkPermit::query()->create([
            'site_id' => $site->id,
            'checklist_number' => $number,
            'name' => 'Permit '.$number,
            'description' => null,
            'category' => 1,
            'mandatory' => false,
            'last_updated' => now(),
        ]);
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function buildSpreadsheet(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Work Permit Tasks');
        $sheet->fromArray([
            'Work permit *',
            'Work type',
            'Name (EN) *',
            'Name (AR) *',
            'Description',
            'Required (0=No, 1=Yes)',
            'Order (optional, integer)',
        ], null, 'A1');

        $rowNumber = 2;
        foreach ($rows as $row) {
            $sheet->fromArray($row, null, 'A'.$rowNumber);
            $rowNumber++;
        }

        $path = storage_path('app/temp/work_permit_task_import_test_'.uniqid().'.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
