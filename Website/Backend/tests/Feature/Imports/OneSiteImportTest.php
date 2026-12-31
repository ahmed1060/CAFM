<?php

namespace Tests\Feature\Imports;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Exports\AssetTemplateExport;
use App\Imports\AssetTemplateImport;
use App\Imports\MaintenanceTaskTemplateImport;
use App\Imports\WorkPermitTaskTemplateImport;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkPermit;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** A8: a template and an import are for one site, chosen first. Importing sites themselves is not part of it. */
class OneSiteImportTest extends TestCase
{
    use RefreshDatabase;

    private const LISTS = ['assets', 'buildings', 'floors', 'units', 'checklists', 'maintenance-tasks', 'ppm-plans', 'incidents', 'work-permits', 'work-permit-tasks'];

    private Site $here;

    private Site $there;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create(['name' => 'Company', 'type' => CompanyTypeEnum::CORPORATION]);
        [$this->here, $this->there] = array_map(fn (string $name) => Site::query()->create([
            'company_id' => $company->id, 'name' => ['en' => $name, 'ar' => $name], 'status' => SiteStatusEnum::ACTIVE,
        ]), ['Here', 'There']);
    }

    protected function tearDown(): void
    {
        array_map(fn (string $file) => @unlink($file), $this->files);
        parent::tearDown();
    }

    public function test_every_template_is_for_the_site_asked_for(): void
    {
        $this->signIn(UserRoleEnum::SUPER_ADMIN);
        foreach (self::LISTS as $list) {
            $this->getJson("/api/v1/{$list}/template")->assertStatus(422)->assertJsonValidationErrors('site_id');
            $names = IOFactory::load($this->template($list, $this->there))->getSheetNames();
            $this->assertSame("Site {$this->there->id}", end($names), $list);
        }

        $this->signIn(UserRoleEnum::SUPERVISOR, $this->here);
        $this->getJson("/api/v1/ppm-plans/template?site_id={$this->there->id}")->assertForbidden();
    }

    public function test_the_lists_in_a_template_are_that_sites_only(): void
    {
        $this->signIn(UserRoleEnum::SUPER_ADMIN);
        foreach ([$this->here, $this->there] as $site) {
            $name = $site->getTranslation('name', 'en');
            $this->checklist($name, [$site]);
            $this->permit($name, $site);
            Building::query()->create(['site_id' => $site->id, 'name' => ['en' => $name, 'ar' => $name]]);
            Department::query()->create(['name' => ['en' => $name, 'ar' => $name], 'code' => strtoupper($name), 'active' => true])->sites()->sync([$site->id]);
        }

        foreach ([['ppm-plans', 'Checklists'], ['ppm-plans', 'Departments'], ['maintenance-tasks', 'PPM Checklists'], ['work-permit-tasks', 'Work Permits'], ['floors', 'Buildings'], ['units', 'Buildings']] as [$list, $sheet]) {
            $cells = json_encode(IOFactory::load($this->template($list, $this->here))->getSheetByName($sheet)->toArray());
            $this->assertStringContainsString('Here', $cells, "{$list} {$sheet}");
            $this->assertStringNotContainsString('There', $cells, "{$list} {$sheet}");
        }
    }

    public function test_a_file_made_for_another_site_is_refused(): void
    {
        Bus::fake();
        $this->signIn(UserRoleEnum::SUPER_ADMIN);
        foreach (self::LISTS as $list) {
            $file = $this->template($list, $this->here);
            $message = $this->upload($list, $file, $this->there)->assertStatus(422)->assertJsonValidationErrors('file')->json('message');
            $this->assertStringContainsString('"Here"', $message, $list);
        }
        $this->assertDatabaseCount('import_batches', 0);

        foreach (self::LISTS as $list) {
            $this->upload($list, $this->template($list, $this->here), $this->here)->assertStatus(202);
        }
        // A file with no site on it, such as one filled before this change: its rows are checked instead.
        $this->upload('assets', $this->sheet('Assets', []), $this->there)->assertStatus(202);
        $this->postJson('/api/v1/maintenance-tasks/import', ['file' => new UploadedFile($file, 'a.xlsx', null, null, true)])->assertStatus(422)->assertJsonValidationErrors('site_id');
    }

    public function test_the_refusal_does_not_name_a_site_the_person_may_not_see(): void
    {
        Bus::fake();
        $this->signIn(UserRoleEnum::SUPER_ADMIN);
        $file = $this->template('ppm-plans', $this->there);
        $this->signIn(UserRoleEnum::SUPERVISOR, $this->here);

        $message = $this->upload('ppm-plans', $file, $this->here)->assertStatus(422)->json('message');
        $this->assertStringNotContainsString('There', $message);
        $this->assertStringContainsString('"Here"', $message);
    }

    public function test_tasks_go_only_to_the_checklists_and_permits_of_the_chosen_site(): void
    {
        $this->actingAs($this->signIn(UserRoleEnum::SUPER_ADMIN));
        $shared = $this->checklist('Shared', [$this->here, $this->there]);
        $other = $this->checklist('Other', [$this->there]);
        $file = $this->sheet('Maintenance Tasks', [[$shared->id, 'Task', 'مهمة'], [$other->id, 'Task', 'مهمة']]);
        // A checklist offered at both sites is fine for either, whichever it was made for.
        $result = app(MaintenanceTaskTemplateImport::class)->import($file, ['site_id' => $this->here->id, 'allowed_site_ids' => [$this->here->id]]);
        $this->assertSame([2], array_column($result['created'], 'row'), json_encode($result));
        $this->assertStringContainsString('not offered at this site', $result['errors'][0]['message']);

        $file = $this->sheet('Work Permit Tasks', [[$this->permit('A', $this->here)->id, null, 'Task', 'مهمة'], [$this->permit('B', $this->there)->id, null, 'Task', 'مهمة']]);
        $result = app(WorkPermitTaskTemplateImport::class)->import($file, ['site_id' => $this->here->id]);
        $this->assertSame([2], array_column($result['created'], 'row'), json_encode($result));
        $this->assertSame([3], array_column($result['errors'], 'row'));
    }

    public function test_asset_numbers_start_after_the_ones_given_and_unused_rows_are_left_out(): void
    {
        $this->actingAs($this->signIn(UserRoleEnum::SUPER_ADMIN));
        $year = date('Y');
        Asset::query()->create(['site_id' => $this->there->id, 'serial_number' => "THERE-{$year}-007", 'name' => ['en' => 'Pump', 'ar' => 'مضخة']]);

        $path = $this->template('assets', $this->there);
        $book = IOFactory::load($path);
        $sheet = $book->getSheetByName('Assets');
        $this->assertSame("THERE-{$year}-008", $sheet->getCell('A2')->getValue());
        $sheet->setCellValue('B2', 'Fan')->setCellValue('C2', 'مروحة');
        (new Xlsx($book))->save($path);

        $result = app(AssetTemplateImport::class)->import($path, ['site_id' => $this->there->id]);
        $this->assertSame(["THERE-{$year}-008"], array_column($result['created'], 'serial_number'));
        $this->assertSame([], $result['errors']);
        $this->files[] = $without = app(AssetTemplateExport::class)->build();
        $this->assertNull(IOFactory::load($without)->getSheetByName('Assets')->getCell('A2')->getValue());
    }

    private function signIn(string $role, ?Site $site = null): User
    {
        $user = User::factory()->create(['status' => UserStatusEnum::ACTIVE, 'current_site_id' => $site?->id, 'company_id' => $site?->company_id]);
        $user->assignRole($role);
        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    private function template(string $list, Site $site): string
    {
        return $this->files[] = $this->get("/api/v1/{$list}/template?site_id={$site->id}")->assertOk()->baseResponse->getFile()->getPathname();
    }

    private function upload(string $list, string $path, Site $site): \Illuminate\Testing\TestResponse
    {
        return $this->post("/api/v1/{$list}/import", [
            'file' => new UploadedFile($path, 'file.xlsx', null, null, true), 'site_id' => $site->id,
        ], ['Accept' => 'application/json']);
    }

    /** @param  list<list<mixed>>  $rows */
    private function sheet(string $title, array $rows): string
    {
        $book = new Spreadsheet();
        $book->getActiveSheet()->setTitle($title)->fromArray([['Heading'], ...$rows]);
        $path = storage_path('app/one-site-'.uniqid().'.xlsx');
        (new Xlsx($book))->save($path);

        return $this->files[] = $path;
    }

    /** @param  list<Site>  $sites */
    private function checklist(string $name, array $sites): Checklist
    {
        $checklist = Checklist::query()->create(['name' => ['en' => $name, 'ar' => $name], 'site_id' => end($sites)->id]);
        $checklist->sites()->sync(array_column($sites, 'id'));

        return $checklist;
    }

    private function permit(string $name, Site $site): WorkPermit
    {
        return WorkPermit::query()->create(['site_id' => $site->id, 'name' => $name, 'checklist_number' => 'SCL-'.$name, 'category' => 1, 'mandatory' => false, 'last_updated' => now()]);
    }
}
