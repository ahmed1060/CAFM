<?php

namespace Tests\Feature\Exports;

use App\Enums\CompanyTypeEnum;
use App\Enums\ExportBatchStatus;
use App\Enums\ExportBatchType;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportBatchType;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\ExportBatch;
use App\Models\ImportBatch;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/** An export, an import result and a template hold only what the person asking may see. */
class FilesStayWithTheirOwnerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_an_export_and_an_import_result_open_for_their_owner_and_the_super_admin(): void
    {
        $owner = $this->user(UserRoleEnum::ADMIN, $this->site('Own'));
        $export = ExportBatch::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $owner->id,
            'type' => ExportBatchType::COMPANIES,
            'status' => ExportBatchStatus::PENDING,
        ]);
        $import = ImportBatch::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $owner->id,
            'type' => ImportBatchType::CHECKLISTS,
            'status' => ImportBatchStatus::COMPLETED,
            'original_filename' => 'x.xlsx',
        ]);
        $open = function (User $user, int $status) use ($export, $import): void {
            Sanctum::actingAs($user, ['*']);
            $this->getJson("/api/v1/exports/{$export->uuid}")->assertStatus($status);
            $this->getJson("/api/v1/import-batches/{$import->uuid}")->assertStatus($status);
            // The file isn't built yet: 409 is what someone who may have it gets.
            $this->getJson("/api/v1/exports/{$export->uuid}/download")->assertStatus($status === 200 ? 409 : 403);
        };

        $open($owner, 200);
        $open($this->user(UserRoleEnum::SUPER_ADMIN, $this->site('Any')), 200);
        $open($this->user(UserRoleEnum::ADMIN, $this->site('Other')), 403);
    }

    public function test_the_ppm_plan_template_lists_the_checklists_of_the_chosen_site(): void
    {
        $own = $this->site('Own');
        $other = $this->site('Other');
        foreach (['Own checklist' => $own, 'Other checklist' => $other] as $name => $site) {
            Checklist::query()->create(['name' => ['en' => $name, 'ar' => $name], 'frequency' => 3])->sites()->sync([$site->id]);
        }

        $this->assertSame(['Own checklist'], $this->templateChecklists($this->user(UserRoleEnum::SUPERVISOR, $own)));
        $this->assertSame(
            ['Other checklist'],
            $this->templateChecklists($this->user(UserRoleEnum::SUPER_ADMIN, $own), $other)
        );
    }

    /** @return list<string> */
    private function templateChecklists(User $user, ?Site $site = null): array
    {
        Sanctum::actingAs($user, ['*']);
        $file = $this->get('/api/v1/ppm-plans/template'.($site ? "?site_id={$site->id}" : ''))->assertOk()->baseResponse->getFile()->getPathname();

        try {
            $rows = IOFactory::load($file)->getSheetByName('Checklists')->toArray();
        } finally {
            @unlink($file);
        }

        return array_values(array_filter(array_column(array_slice($rows, 1), 1)));
    }

    private function site(string $name): Site
    {
        $company = Company::query()->create(['name' => "{$name} Co", 'type' => CompanyTypeEnum::CORPORATION]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function user(string $role, Site $site): User
    {
        $user = User::factory()->create(['status' => UserStatusEnum::ACTIVE, 'current_site_id' => $site->id, 'company_id' => $site->company_id]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([$site->id => ['is_primary' => true, 'joined_at' => now()]]);

        return $user;
    }
}
