<?php

namespace Tests\Feature\Integrity;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Exports\ChecklistTemplateExport;
use App\Imports\ChecklistTemplateImport;
use App\Models\AssetCategory;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Support\MaintenanceDepartment;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

/**
 * CLS-06: the PPM plan is the only place that says how often a checklist runs. The checklist
 * shows the frequency of the plans that use it, and has none of its own.
 */
class ChecklistFrequencyTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Site $site;

    private Site $otherCompanySite;

    private AssetCategory $category;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::query()->create(['name' => 'Test Co', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = $this->site($this->company, 'North Site');
        $other = Company::query()->create(['name' => 'Other Co', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->otherCompanySite = $this->site($other, 'South Site');
        $this->category = AssetCategory::query()->create(['name' => ['en' => 'HVAC', 'ar' => 'تكييف'], 'level' => 1]);

        Sanctum::actingAs($this->supervisor());
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    public function test_a_checklist_is_saved_without_a_frequency_and_one_sent_by_an_older_app_is_ignored(): void
    {
        $payload = [
            'category_id' => $this->category->id,
            'site_ids' => [$this->site->id],
            'name' => ['en' => 'Filter check', 'ar' => 'فحص الفلاتر'],
        ];

        $this->postJson('/api/v1/checklists', $payload)
            ->assertSuccessful()
            ->assertJsonPath('data.frequency', null)
            ->assertJsonPath('data.frequencies', []);

        $id = $this->postJson('/api/v1/checklists', $payload + ['frequency' => FrequencyEnum::YEARLY])
            ->assertSuccessful()
            ->assertJsonPath('data.frequency', null)
            ->json('data.id');
        $this->putJson("/api/v1/checklists/{$id}", ['frequency' => FrequencyEnum::DAILY, 'duration' => '1 hour'])
            ->assertOk()
            ->assertJsonPath('data.frequency', null)
            ->assertJsonPath('data.duration', '1 hour');

        $this->assertNull(DB::table('ppm_checklists')->where('id', $id)->value('frequency'));
    }

    public function test_it_shows_the_frequency_of_the_plans_that_use_it(): void
    {
        $checklist = $this->checklist([$this->site]);
        // Saved before CLS-06: the old value stays in the table and is not read.
        DB::table('ppm_checklists')->where('id', $checklist->id)->update(['frequency' => FrequencyEnum::YEARLY]);

        $monthly = $this->plan($this->site, FrequencyEnum::MONTHLY, $checklist);
        $this->getJson("/api/v1/checklists/{$checklist->id}")->assertOk()
            ->assertJsonPath('data.frequency', FrequencyEnum::MONTHLY)
            ->assertJsonPath('data.frequencies', [FrequencyEnum::MONTHLY]);

        // Changing the plan is enough.
        $monthly->update(['frequency' => FrequencyEnum::QUARTERLY]);
        $this->getJson("/api/v1/checklists/{$checklist->id}")->assertOk()
            ->assertJsonPath('data.frequency', FrequencyEnum::QUARTERLY);

        // Two plans with two frequencies: both are listed.
        $this->plan($this->site, FrequencyEnum::WEEKLY, $checklist);
        $this->getJson('/api/v1/checklists')->assertOk()
            ->assertJsonPath('data.0.frequency', null)
            ->assertJsonPath('data.0.frequencies', [FrequencyEnum::WEEKLY, FrequencyEnum::QUARTERLY]);
    }

    public function test_a_plan_at_a_site_the_user_cannot_see_gives_nothing_away(): void
    {
        $shared = $this->checklist([$this->site, $this->otherCompanySite]);
        $this->plan($this->otherCompanySite, FrequencyEnum::DAILY, $shared);

        $this->getJson("/api/v1/checklists/{$shared->id}")->assertOk()->assertJsonPath('data.frequencies', []);
        $this->assertSame([], $this->listedIds(FrequencyEnum::DAILY));
        $this->getJson('/api/v1/checklists/stats')->assertOk()->assertJsonPath('daily_checks', 0);

        $superAdmin = User::factory()->create(['status' => UserStatusEnum::ACTIVE, 'current_site_id' => null]);
        $superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($superAdmin);
        $this->getJson("/api/v1/checklists/{$shared->id}")->assertOk()->assertJsonPath('data.frequencies', [FrequencyEnum::DAILY]);
    }

    public function test_the_filter_the_cards_and_the_export_go_by_the_plans(): void
    {
        $weekly = $this->checklist([$this->site], 'Weekly one');
        $both = $this->checklist([$this->site], 'Daily and yearly');
        $this->checklist([$this->site], 'Unused');
        $this->plan($this->site, FrequencyEnum::WEEKLY, $weekly);
        $this->plan($this->site, FrequencyEnum::DAILY, $both);
        $this->plan($this->site, FrequencyEnum::YEARLY, $both);

        $this->assertSame([$weekly->id], $this->listedIds(FrequencyEnum::WEEKLY));
        $this->assertSame([$both->id], $this->listedIds(FrequencyEnum::YEARLY));
        $this->assertSame([], $this->listedIds(FrequencyEnum::MONTHLY));

        $this->getJson('/api/v1/checklists/stats')->assertOk()->assertJson([
            'total_templates' => 3,
            'daily_checks' => 1,
            'weekly_monthly' => 1,
            'quarterly_plus' => 1,
        ]);

        $response = $this->get('/api/v1/checklists/export')->assertOk();
        $this->files[] = $path = $response->baseResponse->getFile()->getPathname();
        $rows = collect(IOFactory::load($path)->getActiveSheet()->toArray())->keyBy(1);
        $this->assertSame('Weekly', $rows['Weekly one'][9]);
        $this->assertSame('Daily, Yearly', $rows['Daily and yearly'][9]);
        $this->assertSame('', (string) $rows['Unused'][9]);
        $this->assertSame('1', $this->get('/api/v1/checklists/export?frequency='.FrequencyEnum::WEEKLY)->assertOk()->headers->get('X-Export-Row-Count'));
    }

    public function test_a_machine_plan_shows_its_own_interval_and_not_the_frequency_it_counts_in(): void
    {
        $byHours = $this->checklist([$this->site], 'By hours');
        $everySix = $this->checklist([$this->site], 'Every six months');
        $either = $this->checklist([$this->site], 'Hours or a month');
        $this->plan($this->site, FrequencyEnum::MONTHLY, $byHours)->update(['hours_interval' => 500]);
        $this->plan($this->site, FrequencyEnum::MONTHLY, $everySix)->update(['calendar_every' => 6]);
        $this->plan($this->site, FrequencyEnum::MONTHLY, $either)->update(['hours_interval' => 250, 'calendar_every' => 1]);

        $this->getJson("/api/v1/checklists/{$byHours->id}")->assertOk()
            ->assertJsonPath('data.frequency', null)
            ->assertJsonPath('data.frequencies', [])
            ->assertJsonPath('data.schedules', [['frequency' => FrequencyEnum::MONTHLY, 'hours_interval' => 500, 'calendar_every' => null]]);

        $this->assertSame([$either->id], $this->listedIds(FrequencyEnum::MONTHLY));
        $this->getJson('/api/v1/checklists/stats')->assertOk()->assertJson(['total_templates' => 3, 'weekly_monthly' => 1]);

        $labels = Checklist::query()->with('ppmPlans')->orderBy('id')->get()->map->planFrequencyLabels()->all();
        $this->assertSame(['Every 500 running hours', 'Every 6 months', 'Every 250 running hours or Monthly'], $labels);
    }

    public function test_the_excel_template_has_no_frequency_and_an_older_file_still_imports(): void
    {
        $template = app(ChecklistTemplateExport::class)->build(['site_id' => $this->site->id]);
        $book = IOFactory::load($template);
        $sheet = $book->getSheetByName('Checklists');
        $this->assertStringNotContainsString('Frequency', implode(' ', $sheet->rangeToArray('A1:G1')[0]));
        $sheet->fromArray(['New file', 'ملف جديد', $this->category->id, '30 minutes', 'Gloves'], null, 'A2');
        $this->import($book, $template);

        $old = new Spreadsheet();
        $old->getActiveSheet()->setTitle('Checklists')->fromArray([
            ['Name (EN) *', 'Name (AR) *', 'Category', 'Frequency *', 'Duration (e.g. 45 minutes)', 'Safety Notes', 'Asset Name'],
            ['Old file', 'ملف قديم', $this->category->id, 'Weekly', '45 minutes', 'Goggles'],
        ]);
        $this->import($old, storage_path('app/checklists_old_'.uniqid().'.xlsx'));

        $saved = Checklist::query()->orderBy('id')->get();
        $this->assertSame(['30 minutes', '45 minutes'], $saved->pluck('duration')->all());
        $this->assertSame(['Gloves', 'Goggles'], $saved->pluck('safety_notes')->all());
        $this->assertSame(0, DB::table('ppm_checklists')->whereNotNull('frequency')->count());
    }

    private function import(Spreadsheet $book, string $path): void
    {
        $this->files[] = $path;
        IOFactory::createWriter($book, 'Xlsx')->save($path);
        $result = app(ChecklistTemplateImport::class)->import($path, ['site_id' => $this->site->id]);
        $this->assertSame([], $result['errors'], json_encode($result));
        $this->assertCount(1, $result['created']);
    }

    /** @return list<int> */
    private function listedIds(int $frequency): array
    {
        return collect($this->getJson("/api/v1/checklists?frequency={$frequency}")->assertOk()->json('data'))->pluck('id')->all();
    }

    /** @param  list<Site>  $sites */
    private function checklist(array $sites, string $name = 'Checklist'): Checklist
    {
        $checklist = Checklist::query()->create([
            'site_id' => $sites[0]->id,
            'category_id' => $this->category->id,
            'name' => ['en' => $name, 'ar' => 'قائمة'],
        ]);
        $checklist->sites()->sync(array_map(fn (Site $site) => $site->id, $sites));

        return $checklist;
    }

    private function plan(Site $site, int $frequency, Checklist $checklist): PpmPlan
    {
        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'خطة'],
            'frequency' => $frequency,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
            'department_id' => MaintenanceDepartment::id($site->company_id),
        ]);
        $plan->checklists()->attach($checklist->id);

        return $plan;
    }

    private function site(Company $company, string $name): Site
    {
        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function supervisor(): User
    {
        $user = User::factory()->create([
            'company_id' => $this->company->id,
            'current_site_id' => $this->site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole(UserRoleEnum::SUPERVISOR);
        $user->assignedDepartments()->syncWithoutDetaching([MaintenanceDepartment::id($this->company->id)]);
        $user->assignedSites()->syncWithoutDetaching([$this->site->id => ['is_primary' => true, 'joined_at' => now()]]);

        return $user;
    }
}
