<?php

namespace Tests\Feature\WorkPermits;

use App\Enums\CompanyTypeEnum;
use App\Enums\SafetyCategoryEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkPermitWorkTypeEnum;
use App\Exports\WorkPermitDataExport;
use App\Exports\WorkPermitTemplateExport;
use App\Imports\WorkPermitTemplateImport;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkPermit;
use App\Models\WorkPermitTask;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * CLS-07: the permit itself says what kind of work it covers; before, only its tasks could.
 */
class WorkPermitTypeTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private AssetCategory $category;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create(['name' => 'Test Co', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'North Site', 'ar' => 'الموقع الشمالي'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $this->category = AssetCategory::query()->create(['name' => ['en' => 'HVAC', 'ar' => 'تكييف'], 'level' => 1]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'current_site_id' => $this->site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        $this->actingAs($user);
        Sanctum::actingAs($user);
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    public function test_a_permit_keeps_its_own_type(): void
    {
        $id = $this->postJson('/api/v1/work-permits', $this->payload(['work_type' => WorkPermitWorkTypeEnum::HOT_WORK]))
            ->assertSuccessful()
            ->assertJsonPath('data.work_type', WorkPermitWorkTypeEnum::HOT_WORK)
            ->assertJsonPath('data.work_type_label', 'Hot Work')
            ->json('data.id');

        // An edit that says nothing about the type, as an older client sends, leaves it.
        $this->putJson("/api/v1/work-permits/{$id}", ['name' => 'Renamed'])->assertSuccessful();
        $this->assertSame(WorkPermitWorkTypeEnum::HOT_WORK, WorkPermit::query()->findOrFail($id)->work_type);

        $this->putJson("/api/v1/work-permits/{$id}", ['work_type' => WorkPermitWorkTypeEnum::EXCAVATION])->assertSuccessful();
        $this->getJson("/api/v1/work-permits/{$id}")->assertOk()->assertJsonPath('data.work_type_label', 'Excavation');
    }

    public function test_an_older_client_saves_a_permit_without_a_type_and_a_wrong_type_is_refused(): void
    {
        $this->postJson('/api/v1/work-permits', $this->payload())
            ->assertSuccessful()
            ->assertJsonPath('data.work_type', null)
            ->assertJsonPath('data.work_type_label', null);

        $this->postJson('/api/v1/work-permits', $this->payload(['work_type' => 99]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('work_type');
    }

    public function test_the_list_and_the_counts_filter_by_type(): void
    {
        $hot = $this->permit('SCL-901', WorkPermitWorkTypeEnum::HOT_WORK);
        $this->permit('SCL-902', WorkPermitWorkTypeEnum::EXCAVATION);
        $this->permit('SCL-903', null);

        $query = '?work_type=' . WorkPermitWorkTypeEnum::HOT_WORK;
        $ids = collect($this->getJson('/api/v1/work-permits' . $query)->assertOk()->json('data'))->pluck('id')->all();

        $this->assertSame([$hot->id], $ids);
        $this->getJson('/api/v1/work-permits/stats' . $query)->assertOk()->assertJsonFragment(['total_checklists' => 1]);
    }

    public function test_old_permits_take_the_type_their_tasks_agree_on(): void
    {
        $agreed = $this->permit('SCL-911', null);
        $this->task($agreed, WorkPermitWorkTypeEnum::HOT_WORK);
        $this->task($agreed, WorkPermitWorkTypeEnum::HOT_WORK);
        $this->task($agreed, null);
        $this->task($agreed, WorkPermitWorkTypeEnum::EXCAVATION)->delete();

        $mixed = $this->permit('SCL-912', null);
        $this->task($mixed, WorkPermitWorkTypeEnum::HOT_WORK);
        $this->task($mixed, WorkPermitWorkTypeEnum::EXCAVATION);

        $untyped = $this->permit('SCL-913', null);
        $this->task($untyped, null);

        $migration = require database_path('migrations/2026_12_25_120000_add_work_type_to_work_permits.php');
        $migration->fillFromTasks();

        $this->assertSame(WorkPermitWorkTypeEnum::HOT_WORK, $agreed->fresh()->work_type);
        $this->assertNull($mixed->fresh()->work_type);
        $this->assertNull($untyped->fresh()->work_type);
        $this->assertSame(2, $mixed->tasks()->whereNotNull('work_type')->count());
    }

    public function test_the_excel_template_carries_the_type_and_a_file_without_it_still_imports(): void
    {
        $phase = array_values(SafetyCategoryEnum::labels())[0];
        $path = $this->template(['B2' => 'Welding', 'D2' => $phase, 'H2' => 'Hot Work', 'B3' => 'Digging', 'D3' => $phase, 'H3' => 'Gardening']);

        $result = app(WorkPermitTemplateImport::class)->import($path, ['site_id' => $this->site->id]);
        $this->assertCount(1, $result['created'], json_encode($result));
        $this->assertSame(WorkPermitWorkTypeEnum::HOT_WORK, WorkPermit::query()->findOrFail($result['created'][0]['id'])->work_type);
        // A word that is not on the list is reported on its row, not dropped.
        $this->assertSame([3], array_column($result['errors'], 'row'));

        $old = $this->template(['B2' => 'Old file', 'D2' => $phase]);
        $book = IOFactory::load($old);
        $book->getSheet(0)->removeColumn('H');
        IOFactory::createWriter($book, 'Xlsx')->save($old);

        $result = app(WorkPermitTemplateImport::class)->import($old, ['site_id' => $this->site->id]);
        $this->assertCount(1, $result['created'], json_encode($result));
        $this->assertNull(WorkPermit::query()->findOrFail($result['created'][0]['id'])->work_type);
    }

    public function test_the_export_names_the_type(): void
    {
        $permit = $this->permit('SCL-921', WorkPermitWorkTypeEnum::HEAVY_LIFTING);

        $path = app(WorkPermitDataExport::class)->build([$permit]);
        $this->files[] = $path;
        [$headers, $row] = IOFactory::load($path)->getSheet(0)->toArray();

        $this->assertSame('Heavy Lifting', $row[array_search('Permit Type', $headers, true)]);
    }

    public function test_attaching_an_asset_that_is_already_linked_is_not_an_error(): void
    {
        $permit = $this->permit('SCL-931', null);
        $assets = collect(['A-1', 'A-2'])->map(fn (string $serial) => Asset::query()->create([
            'site_id' => $this->site->id,
            'category_id' => $this->category->id,
            'name' => ['en' => $serial, 'ar' => $serial],
            'serial_number' => $serial,
        ]));
        $url = "/api/v1/work-permits/{$permit->id}/attach-assets";

        $this->postJson($url, ['asset_ids' => [$assets[0]->id]])->assertSuccessful();
        $this->postJson($url, ['asset_ids' => $assets->pluck('id')->all()])->assertSuccessful();

        $this->assertEqualsCanonicalizing($assets->pluck('id')->all(), $permit->assets()->pluck('assets.id')->all());
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(array $extra = []): array
    {
        return [
            'site_id' => $this->site->id,
            'asset_category_id' => $this->category->id,
            'name' => 'Permit',
            'category' => SafetyCategoryEnum::all()[0],
            ...$extra,
        ];
    }

    private function permit(string $number, ?int $type): WorkPermit
    {
        return WorkPermit::query()->create([
            'checklist_number' => $number,
            'name' => 'Permit ' . $number,
            'category' => SafetyCategoryEnum::all()[0],
            'work_type' => $type,
            'mandatory' => false,
            'site_id' => $this->site->id,
            'last_updated' => now(),
        ]);
    }

    private function task(WorkPermit $permit, ?int $type): WorkPermitTask
    {
        return WorkPermitTask::query()->create([
            'work_permit_id' => $permit->id,
            'work_type' => $type,
            'name' => ['en' => 'Task', 'ar' => 'مهمة'],
            'required' => true,
            'order' => 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $cells
     */
    private function template(array $cells): string
    {
        $path = app(WorkPermitTemplateExport::class)->build($this->site->id);
        $this->files[] = $path;
        $book = IOFactory::load($path);
        foreach ($cells as $cell => $value) {
            $book->getSheet(0)->setCellValue($cell, $value);
        }
        IOFactory::createWriter($book, 'Xlsx')->save($path);

        return $path;
    }
}
