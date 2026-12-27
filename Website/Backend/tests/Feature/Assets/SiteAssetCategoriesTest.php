<?php

namespace Tests\Feature\Assets;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\SafetyCategoryEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Exports\AssetTemplateExport;
use App\Exports\ChecklistTemplateExport;
use App\Exports\WorkPermitTemplateExport;
use App\Imports\AssetTemplateImport;
use App\Imports\ChecklistTemplateImport;
use App\Imports\WorkPermitTemplateImport;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkPermit;
use App\Support\SiteAssetCategories;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * CC-27 (D19): one shared asset category tree, and each site has its own list out of it. New
 * assets, checklists and work permits use the site's list; what is already saved stays as it is.
 */
class SiteAssetCategoriesTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Site $siteA;

    private Site $siteB;

    private AssetCategory $hvac;

    private AssetCategory $chillers;

    private AssetCategory $screw;

    private AssetCategory $plumbing;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');

        $this->company = Company::query()->create(['name' => 'Sample Co', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->siteA = $this->makeSite($this->company, 'Gardenia');
        $this->hvac = $this->category('HVAC', 1);
        $this->chillers = $this->category('Chillers', 2, $this->hvac);
        $this->screw = $this->category('Screw', 3, $this->chillers);
        $this->plumbing = $this->category('Plumbing', 1);
        $this->siteB = $this->makeSite($this->company, 'Lotus');
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    public function test_every_site_uses_the_whole_tree_until_its_list_is_edited(): void
    {
        $all = [$this->hvac->id, $this->chillers->id, $this->screw->id, $this->plumbing->id];

        $this->assertSame($all, $this->listOf($this->siteA), 'a category added after the site');
        $this->assertSame($all, $this->listOf($this->siteB), 'a site added after the categories');
    }

    public function test_the_migration_gives_the_whole_tree_to_the_sites_that_exist(): void
    {
        $deleted = $this->category('Old', 1);
        $deleted->delete();
        $migration = require database_path('migrations/2026_12_24_130100_give_every_site_the_whole_asset_category_tree.php');

        DB::table('asset_category_site')->delete();
        $migration->up();
        $migration->up();

        $all = [$this->hvac->id, $this->chillers->id, $this->screw->id, $this->plumbing->id];
        $this->assertSame($all, $this->listOf($this->siteA));
        $this->assertSame($all, $this->listOf($this->siteB));
    }

    public function test_an_admin_sets_the_list_of_one_site_only(): void
    {
        Sanctum::actingAs($this->user(UserRoleEnum::SUPER_ADMIN));

        $this->getJson("/api/v1/sites/{$this->siteA->id}/asset-categories")
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.offered', true);

        // Only the type is sent: its sub category and category come with it.
        $this->putJson("/api/v1/sites/{$this->siteA->id}/asset-categories", ['asset_category_ids' => [$this->screw->id]])
            ->assertOk()
            ->assertJsonPath('data.1.offered', false);

        $this->assertSame([$this->hvac->id, $this->chillers->id, $this->screw->id], $this->listOf($this->siteA));
        $this->assertCount(4, $this->listOf($this->siteB));

        $this->putJson("/api/v1/sites/{$this->siteA->id}/asset-categories", ['asset_category_ids' => []])->assertOk();
        $this->assertSame([], $this->listOf($this->siteA));

        $this->putJson("/api/v1/sites/{$this->siteA->id}/asset-categories", ['asset_category_ids' => [99999]])
            ->assertStatus(422)->assertJsonValidationErrors('asset_category_ids');
    }

    public function test_the_list_needs_the_site_and_its_permission(): void
    {
        $other = $this->makeSite(Company::query()->create(['name' => 'Other', 'type' => CompanyTypeEnum::CORPORATION]), 'Else');
        $url = "/api/v1/sites/{$this->siteA->id}/asset-categories";

        Sanctum::actingAs($this->user(UserRoleEnum::TECHNICIAN, $this->siteA));
        $this->putJson($url, ['asset_category_ids' => []])->assertForbidden();

        $outsider = $this->user(UserRoleEnum::SITE_MANAGER, $other);
        $outsider->givePermissionTo('sites.edit', 'sites.view_details', 'assets.view_list');
        Sanctum::actingAs($outsider);
        $this->getJson($url)->assertForbidden();
        $this->putJson($url, ['asset_category_ids' => []])->assertForbidden();
        $this->getJson("/api/v1/asset-categories?site_ids[]={$this->siteA->id}")->assertForbidden();

        $this->assertCount(4, $this->listOf($this->siteA));
    }

    public function test_the_form_lists_can_be_limited_to_the_chosen_sites(): void
    {
        SiteAssetCategories::replace($this->siteA->id, [$this->hvac->id]);
        SiteAssetCategories::replace($this->siteB->id, [$this->hvac->id, $this->plumbing->id]);
        Sanctum::actingAs($this->user(UserRoleEnum::SUPER_ADMIN));
        $ids = fn (string $query) => collect($this->getJson('/api/v1/asset-categories' . $query)->assertOk()->json('data'))->pluck('id')->sort()->values()->all();

        $this->assertSame([$this->hvac->id, $this->plumbing->id], $ids("?site_ids[]={$this->siteB->id}"));
        $this->assertSame([$this->hvac->id], $ids("?site_ids[]={$this->siteA->id}&site_ids[]={$this->siteB->id}"));
        $this->assertCount(4, $ids(''), 'System Configuration still shows the whole tree');
    }

    public function test_a_new_category_goes_where_its_parent_is_used(): void
    {
        SiteAssetCategories::replace($this->siteA->id, [$this->plumbing->id]);

        $pumps = $this->category('Pumps', 2, $this->hvac);
        $this->assertNotContains($pumps->id, $this->listOf($this->siteA));
        $this->assertContains($pumps->id, $this->listOf($this->siteB));

        // It moves under Plumbing's neighbour: a site that uses it also uses its new parent.
        $fire = $this->category('Fire', 1);
        SiteAssetCategories::replace($this->siteB->id, [$pumps->id]);
        $pumps->update(['parent_id' => $fire->id]);
        $this->assertContains($fire->id, $this->listOf($this->siteB));
    }

    public function test_a_new_asset_uses_the_sites_list_and_an_old_one_keeps_its_category(): void
    {
        Sanctum::actingAs($this->user(UserRoleEnum::SUPER_ADMIN));
        $create = fn (Site $site, array $category) => $this->postJson('/api/v1/assets', $category + [
            'name' => ['en' => 'Unit', 'ar' => 'وحدة'], 'site_id' => $site->id,
        ]);

        $id = $create($this->siteA, ['category_id' => $this->plumbing->id])->assertSuccessful()->json('data.id');
        SiteAssetCategories::replace($this->siteA->id, [$this->hvac->id, $this->chillers->id]);

        $create($this->siteA, ['category_id' => $this->plumbing->id])->assertStatus(422)->assertJsonValidationErrors('category_id');
        $create($this->siteA, ['category_id' => $this->hvac->id, 'sub_category_id' => $this->chillers->id, 'type_id' => $this->screw->id])
            ->assertStatus(422);
        $create($this->siteA, ['category_id' => $this->hvac->id, 'sub_category_id' => $this->chillers->id])->assertSuccessful();
        $create($this->siteB, ['category_id' => $this->plumbing->id])->assertSuccessful();

        $this->putJson("/api/v1/assets/{$id}", ['category_id' => $this->plumbing->id, 'model' => 'M2'])->assertSuccessful();
        $this->assertSame('M2', Asset::query()->findOrFail($id)->model);
        $this->putJson("/api/v1/assets/{$id}", ['category_id' => $this->hvac->id])->assertSuccessful();
        $this->putJson("/api/v1/assets/{$id}", ['category_id' => $this->plumbing->id])->assertStatus(422);
    }

    public function test_the_asset_list_filters_by_a_category_with_everything_under_it(): void
    {
        foreach (['SN-1' => $this->screw, 'SN-2' => $this->plumbing] as $serial => $category) {
            Asset::query()->create(['serial_number' => $serial, 'name' => ['en' => $serial, 'ar' => $serial], 'site_id' => $this->siteA->id, 'category_id' => $category->id, 'status' => 1]);
        }
        Sanctum::actingAs($this->user(UserRoleEnum::SITE_MANAGER, $this->siteA), ['*']);

        $serials = fn (string $query): array => collect($this->getJson('/api/v1/assets?' . $query)->assertOk()->json('data'))->pluck('serial_number')->sort()->values()->all();

        $this->assertSame(['SN-1'], $serials('category_id=' . $this->hvac->id));
        $this->assertSame(['SN-1'], $serials('category_id=' . $this->chillers->id));
        $this->assertSame(['SN-1'], $serials('category_id=' . $this->screw->id));
        $this->assertSame(['SN-2'], $serials('category_id=' . $this->plumbing->id));
        $this->assertSame(['SN-1', 'SN-2'], $serials(''));
    }

    public function test_a_checklist_uses_a_category_all_its_sites_use(): void
    {
        SiteAssetCategories::replace($this->siteA->id, [$this->hvac->id]);
        Sanctum::actingAs($this->user(UserRoleEnum::SUPER_ADMIN));
        $payload = fn (AssetCategory $category, array $sites) => [
            'category_id' => $category->id,
            'site_ids' => array_map(fn (Site $site) => $site->id, $sites),
            'name' => ['en' => 'Check', 'ar' => 'فحص'],
            'frequency' => FrequencyEnum::MONTHLY,
        ];

        $this->postJson('/api/v1/checklists', $payload($this->plumbing, [$this->siteA, $this->siteB]))
            ->assertStatus(422)->assertJsonValidationErrors('category_id')
            ->assertJsonFragment(['message' => 'This asset category is not used at the site: Gardenia. Choose another one, or add it in the site\'s settings.']);
        $id = $this->postJson('/api/v1/checklists', $payload($this->plumbing, [$this->siteB]))->assertSuccessful()->json('data.id');

        // Its own site stops using the category: the checklist can still be saved, not extended.
        SiteAssetCategories::replace($this->siteB->id, [$this->hvac->id]);
        $this->putJson("/api/v1/checklists/{$id}", ['category_id' => $this->plumbing->id, 'site_ids' => [$this->siteB->id], 'name' => ['en' => 'New name', 'ar' => 'اسم']])
            ->assertSuccessful();
        $this->putJson("/api/v1/checklists/{$id}", ['site_ids' => [$this->siteA->id, $this->siteB->id]])->assertStatus(422);
        $this->assertSame('New name', Checklist::query()->findOrFail($id)->getTranslation('name', 'en'));
    }

    public function test_a_work_permit_uses_the_sites_list(): void
    {
        SiteAssetCategories::replace($this->siteA->id, [$this->hvac->id]);
        Sanctum::actingAs($this->user(UserRoleEnum::SUPER_ADMIN));
        $payload = fn (Site $site) => [
            'site_id' => $site->id, 'asset_category_id' => $this->plumbing->id, 'name' => 'Permit', 'category' => SafetyCategoryEnum::all()[0],
        ];

        $this->postJson('/api/v1/work-permits', $payload($this->siteA))->assertStatus(422)->assertJsonValidationErrors('asset_category_id');
        $id = $this->postJson('/api/v1/work-permits', $payload($this->siteB))->assertSuccessful()->json('data.id');

        $this->putJson("/api/v1/work-permits/{$id}", ['site_id' => $this->siteA->id])->assertStatus(422);
        SiteAssetCategories::replace($this->siteB->id, []);
        $this->putJson("/api/v1/work-permits/{$id}", ['name' => 'Renamed', 'asset_category_id' => $this->plumbing->id])->assertSuccessful();
        $this->assertSame('Renamed', WorkPermit::query()->findOrFail($id)->name);
    }

    public function test_the_excel_templates_list_the_sites_categories(): void
    {
        SiteAssetCategories::replace($this->siteA->id, [$this->hvac->id]);
        $rows = function (string $path): array {
            $this->files[] = $path;

            return collect(IOFactory::load($path)->getSheetByName('Categories')->rangeToArray('A2:A20'))->flatten()->filter()->map(fn ($v) => (int) $v)->values()->all();
        };

        $this->assertSame([$this->hvac->id], $rows(app(AssetTemplateExport::class)->build(['site_id' => $this->siteA->id])));
        $this->assertSame([$this->hvac->id], $rows(app(ChecklistTemplateExport::class)->build(['site_id' => $this->siteA->id])));
        $this->assertSame([$this->hvac->id], $rows(app(WorkPermitTemplateExport::class)->build($this->siteA->id)));
        $this->assertCount(4, $rows(app(AssetTemplateExport::class)->build()));

        Sanctum::actingAs($this->user(UserRoleEnum::SUPER_ADMIN));
        foreach (['assets', 'checklists', 'work-permits'] as $list) {
            $this->get("/api/v1/{$list}/template?site_id={$this->siteA->id}")->assertOk();
            $this->get("/api/v1/{$list}/template")->assertOk();
        }
    }

    public function test_the_excel_imports_refuse_a_category_the_site_does_not_use(): void
    {
        // The same name twice in the tree: the site's own one is meant.
        $twin = $this->category('Plumbing', 2, $this->hvac);
        SiteAssetCategories::replace($this->siteA->id, [$twin->id]);
        $user = $this->user(UserRoleEnum::SUPER_ADMIN);
        $this->actingAs($user);

        $assets = app(AssetTemplateExport::class)->build(['site_id' => $this->siteA->id]);
        $this->fill($assets, 'Assets', ['A2' => 'S-1', 'B2' => 'Pump', 'C2' => 'مضخة', 'D2' => 'Plumbing | Plumbing', 'A3' => 'S-2', 'B3' => 'Chiller', 'C3' => 'مبرد', 'D3' => 'Chillers | Chillers']);
        $result = app(AssetTemplateImport::class)->import($assets, ['site_id' => $this->siteA->id]);
        $this->assertCount(1, $result['created'], json_encode($result));
        $this->assertSame($twin->id, (int) Asset::query()->where('serial_number', 'S-1')->value('category_id'));
        $this->assertStringContainsString('not used at the site: Gardenia', $result['errors'][0]['message']);

        $checklists = app(ChecklistTemplateExport::class)->build(['site_id' => $this->siteA->id]);
        $this->fill($checklists, 'Checklists', ['A2' => 'Check', 'B2' => 'فحص', 'C2' => $this->plumbing->id . ' - Plumbing', 'D2' => 'Monthly']);
        $result = app(ChecklistTemplateImport::class)->import($checklists, ['site_id' => $this->siteA->id]);
        $this->assertSame([], $result['created'], json_encode($result));
        $this->assertStringContainsString('not used at the site: Gardenia', $result['errors'][0]['message']);

        $permits = app(WorkPermitTemplateExport::class)->build($this->siteA->id);
        $this->fill($permits, null, ['B2' => 'Permit', 'D2' => SafetyCategoryEnum::all()[0], 'G2' => $this->plumbing->id . ' - Plumbing']);
        $result = app(WorkPermitTemplateImport::class)->import($permits, ['site_id' => $this->siteA->id]);
        $this->assertSame([], $result['created'], json_encode($result));
        $this->assertStringContainsString('not used at the site: Gardenia', $result['errors'][0]['message']);
    }

    /**
     * @param  array<string, mixed>  $cells
     */
    private function fill(string $path, ?string $sheetName, array $cells): void
    {
        $this->files[] = $path;
        $book = IOFactory::load($path);
        $sheet = $sheetName !== null ? $book->getSheetByName($sheetName) : $book->getSheet(0);
        foreach ($cells as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }
        IOFactory::createWriter($book, 'Xlsx')->save($path);
    }

    /**
     * @return list<int>
     */
    private function listOf(Site $site): array
    {
        return DB::table('asset_category_site')->where('site_id', $site->id)->orderBy('asset_category_id')
            ->pluck('asset_category_id')->map(fn ($id) => (int) $id)->all();
    }

    private function category(string $name, int $level, ?AssetCategory $parent = null): AssetCategory
    {
        return AssetCategory::query()->create(['name' => ['en' => $name, 'ar' => $name], 'level' => $level, 'parent_id' => $parent?->id]);
    }

    private function makeSite(Company $company, string $name): Site
    {
        return Site::query()->create(['company_id' => $company->id, 'name' => ['en' => $name, 'ar' => $name], 'status' => SiteStatusEnum::ACTIVE]);
    }

    private function user(string $role, ?Site $site = null): User
    {
        $user = User::factory()->create(['status' => UserStatusEnum::ACTIVE, 'current_site_id' => $site?->id]);
        $user->assignRole($role);
        if ($site !== null) {
            $user->assignedSites()->syncWithoutDetaching([$site->id => ['is_primary' => true, 'joined_at' => now()]]);
        }

        return $user;
    }
}
