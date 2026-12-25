<?php

namespace Tests\Feature\Integrity;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Department;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\MaintenanceDepartment;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-33 (INT-15, owner decision 17 Dec): a checklist is for one asset or one category, and it
 * is offered at one or more sites. Seeing or using it needs one of its sites; changing it needs
 * all of them. A checklist with no site is the super admin's.
 */
class ChecklistSitesTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Site $siteA;

    private Site $siteB;

    private Site $otherCompanySite;

    private AssetCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->siteA = $this->makeSite($this->company, 'Gardenia');
        $this->siteB = $this->makeSite($this->company, 'Lotus');
        $other = Company::query()->create(['name' => 'Other', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->otherCompanySite = $this->makeSite($other, 'Elsewhere');
        Department::query()->findOrFail(MaintenanceDepartment::id($this->company->id))
            ->sites()->syncWithoutDetaching([$this->siteA->id, $this->siteB->id]);
        $this->category = AssetCategory::query()->create(['name' => ['en' => 'HVAC', 'ar' => 'تكييف'], 'level' => 1]);
    }

    public function test_a_category_checklist_can_be_offered_at_several_sites(): void
    {
        Sanctum::actingAs($this->supervisor([$this->siteA, $this->siteB]));

        $id = $this->postJson('/api/v1/checklists', $this->payload(['site_ids' => [$this->siteB->id, $this->siteA->id]]))
            ->assertSuccessful()
            ->assertJsonPath('data.site_ids', [$this->siteA->id, $this->siteB->id])
            ->json('data.id');

        $checklist = Checklist::query()->findOrFail($id);
        $this->assertSame([$this->siteA->id, $this->siteB->id], $checklist->siteIds());
        $this->assertSame($this->siteA->id, (int) $checklist->site_id);

        // A supervisor can only pick their own company's sites.
        $this->postJson('/api/v1/checklists', $this->payload(['site_ids' => [$this->siteA->id, $this->otherCompanySite->id]]))
            ->assertForbidden();

        // An empty list is refused.
        $this->postJson('/api/v1/checklists', $this->payload(['site_ids' => []]))
            ->assertStatus(422)->assertJsonValidationErrors('site_ids');
    }

    public function test_the_super_admin_must_choose_a_site_and_may_choose_any_company(): void
    {
        $superAdmin = User::factory()->create(['status' => UserStatusEnum::ACTIVE, 'current_site_id' => null]);
        $superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($superAdmin);

        $this->postJson('/api/v1/checklists', $this->payload())
            ->assertStatus(422)->assertJsonValidationErrors('site_ids');

        $this->postJson('/api/v1/checklists', $this->payload(['site_ids' => [$this->siteA->id, $this->otherCompanySite->id]]))
            ->assertSuccessful()
            ->assertJsonPath('data.site_ids', [$this->siteA->id, $this->otherCompanySite->id]);
    }

    public function test_an_asset_checklist_stays_on_its_assets_site(): void
    {
        Sanctum::actingAs($this->supervisor([$this->siteA, $this->siteB]));
        $asset = $this->makeAsset($this->siteA);

        $this->postJson('/api/v1/checklists', $this->payload([
            'category_id' => null,
            'asset_id' => $asset->id,
            'site_ids' => [$this->siteA->id, $this->siteB->id],
        ]))->assertStatus(422)->assertJsonValidationErrors('site_ids');

        $this->postJson('/api/v1/checklists', $this->payload([
            'category_id' => null,
            'asset_id' => $asset->id,
            'site_id' => $this->siteA->id,
        ]))->assertSuccessful()->assertJsonPath('data.site_ids', [$this->siteA->id]);
    }

    public function test_a_checklist_keeps_either_an_asset_or_a_category(): void
    {
        Sanctum::actingAs($this->supervisor([$this->siteA]));
        $checklist = $this->makeChecklist([$this->siteA]);

        $this->putJson("/api/v1/checklists/{$checklist->id}", ['category_id' => null])
            ->assertStatus(422)->assertJsonValidationErrors('category_id');

        $asset = $this->makeAsset($this->siteA);
        $this->putJson("/api/v1/checklists/{$checklist->id}", ['asset_id' => $asset->id])->assertOk();

        $fresh = $checklist->fresh();
        $this->assertSame($asset->id, (int) $fresh->asset_id);
        $this->assertNull($fresh->category_id);
        $this->assertSame([$this->siteA->id], $fresh->siteIds());
    }

    public function test_one_of_its_sites_is_enough_to_see_it_and_all_are_needed_to_change_it(): void
    {
        $shared = $this->makeChecklist([$this->siteA, $this->otherCompanySite]);
        $own = $this->makeChecklist([$this->siteA, $this->siteB]);
        $elsewhere = $this->makeChecklist([$this->otherCompanySite]);
        $siteless = Checklist::query()->create([
            'category_id' => $this->category->id,
            'name' => ['en' => 'Old checklist', 'ar' => 'قديمة'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);

        $supervisor = $this->supervisor([$this->siteA, $this->siteB]);
        Sanctum::actingAs($supervisor);

        $listed = collect($this->getJson('/api/v1/checklists?per_page=50')->assertOk()->json('data'))->pluck('id')->all();
        sort($listed);
        $this->assertSame([$shared->id, $own->id], $listed);

        $this->getJson("/api/v1/checklists/{$shared->id}")->assertOk();
        $this->putJson("/api/v1/checklists/{$shared->id}", ['frequency' => FrequencyEnum::WEEKLY])->assertForbidden();
        $this->deleteJson("/api/v1/checklists/{$shared->id}")->assertForbidden();
        $this->postJson('/api/v1/maintenance-tasks', [
            'checklist_id' => $shared->id,
            'name' => ['en' => 'Check', 'ar' => 'فحص'],
            'required' => true,
        ])->assertForbidden();

        $this->putJson("/api/v1/checklists/{$own->id}", ['frequency' => FrequencyEnum::WEEKLY])->assertOk();
        $this->getJson("/api/v1/checklists/{$elsewhere->id}")->assertForbidden();
        $this->getJson("/api/v1/checklists/{$siteless->id}")->assertForbidden();

        // Someone at site B only sees the checklist offered at A and B.
        $siteBSupervisor = $this->supervisor([$this->siteB]);
        Sanctum::actingAs($siteBSupervisor);
        $this->assertSame(
            [$own->id],
            collect($this->getJson('/api/v1/checklists?per_page=50')->assertOk()->json('data'))->pluck('id')->all()
        );
    }

    public function test_a_site_cannot_be_taken_off_while_its_ppm_plans_use_the_checklist(): void
    {
        Sanctum::actingAs($this->supervisor([$this->siteA, $this->siteB]));
        $checklist = $this->makeChecklist([$this->siteA, $this->siteB]);
        $plan = $this->makePlan($this->siteB);
        $plan->checklists()->attach($checklist->id);

        $this->putJson("/api/v1/checklists/{$checklist->id}", ['site_ids' => [$this->siteA->id]])
            ->assertStatus(422)->assertJsonValidationErrors('site_ids');
        $this->assertSame([$this->siteA->id, $this->siteB->id], $checklist->siteIds());

        $plan->checklists()->detach($checklist->id);
        $this->putJson("/api/v1/checklists/{$checklist->id}", ['site_ids' => [$this->siteA->id]])
            ->assertOk()->assertJsonPath('data.site_ids', [$this->siteA->id]);
    }

    public function test_a_checklist_a_ppm_plan_uses_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->supervisor([$this->siteA]));
        $checklist = $this->makeChecklist([$this->siteA]);
        $plan = $this->makePlan($this->siteA);
        $plan->checklists()->attach($checklist->id);

        $this->deleteJson("/api/v1/checklists/{$checklist->id}")
            ->assertStatus(422)->assertJsonValidationErrors('checklist');
        $this->assertNotSoftDeleted('ppm_checklists', ['id' => $checklist->id]);

        // A completed plan, or one that no longer has it, doesn't hold it.
        $plan->update(['status' => PpmPlanStatusEnum::COMPLETED]);
        $this->deleteJson("/api/v1/checklists/{$checklist->id}")->assertOk();
        $this->assertSoftDeleted('ppm_checklists', ['id' => $checklist->id]);
    }

    public function test_a_ppm_plan_uses_only_checklists_offered_at_its_site(): void
    {
        Carbon::setTestNow('2026-12-17 09:00:00');
        $supervisor = $this->supervisor([$this->siteA, $this->siteB]);
        Sanctum::actingAs($supervisor);
        $offered = $this->makeChecklist([$this->siteA, $this->siteB]);
        $notOffered = $this->makeChecklist([$this->siteA]);
        $maintenance = MaintenanceDepartment::id($this->company->id);

        $payload = [
            'name' => ['en' => 'Monthly HVAC', 'ar' => 'تكييف شهري'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'start_date' => '2026-12-17',
            'site_id' => $this->siteB->id,
            'department_id' => $maintenance,
        ];

        $this->postJson('/api/v1/ppm-plans', $payload + ['checklist_ids' => [$offered->id, $notOffered->id]])
            ->assertStatus(422)->assertJsonValidationErrors('checklist_ids');
        $this->postJson('/api/v1/ppm-plans', $payload + ['checklist_ids' => [$offered->id]])
            ->assertSuccessful();

        // A plan that still links a checklist from before is generated without it.
        $plan = $this->makePlan($this->siteB, ['next_due' => '2026-12-17']);
        $plan->assets()->attach($this->makeAsset($this->siteB)->id);
        $plan->checklists()->attach([$offered->id, $notOffered->id]);
        $offeredTask = $this->makeTask($offered);
        $this->makeTask($notOffered);

        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        $order = WorkOrder::query()->where('ppm_plan_id', $plan->id)->firstOrFail();
        $this->assertSame([$offeredTask->id], $order->maintenanceTasks()->pluck('maintenance_tasks.id')->map(fn ($id) => (int) $id)->all());
        Carbon::setTestNow();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'name' => ['en' => 'Chiller check', 'ar' => 'فحص'],
            'frequency' => FrequencyEnum::MONTHLY,
        ], $overrides);
    }

    /**
     * @param  list<Site>  $sites
     */
    private function makeChecklist(array $sites): Checklist
    {
        $checklist = Checklist::query()->create([
            'site_id' => $sites[0]->id,
            'category_id' => $this->category->id,
            'name' => ['en' => 'Checklist '.Str::random(4), 'ar' => 'قائمة'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);
        $checklist->sites()->sync(array_map(fn (Site $site) => $site->id, $sites));

        return $checklist;
    }

    private function makeTask(Checklist $checklist): MaintenanceTask
    {
        return MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'name' => ['en' => 'Task', 'ar' => 'مهمة'],
            'required' => true,
            'order' => 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makePlan(Site $site, array $overrides = []): PpmPlan
    {
        return PpmPlan::query()->create(array_merge([
            'plan_number' => 'PPM-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'خطة'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
            'department_id' => MaintenanceDepartment::id($this->company->id),
        ], $overrides));
    }

    private function makeAsset(Site $site): Asset
    {
        return Asset::query()->create([
            'serial_number' => 'AST-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Chiller', 'ar' => 'تشيلر'],
            'category_id' => $this->category->id,
            'site_id' => $site->id,
            'status' => 1,
        ]);
    }

    private function makeSite(Company $company, string $name): Site
    {
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        return $site;
    }

    /**
     * @param  list<Site>  $sites
     */
    private function supervisor(array $sites): User
    {
        $user = User::factory()->create([
            'company_id' => $this->company->id,
            'current_site_id' => $sites[0]->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        // Supervisors make checklists and PPM plans, inside their own departments (P1-32, D4).
        $user->assignRole(UserRoleEnum::SUPERVISOR);
        $user->assignedDepartments()->syncWithoutDetaching([MaintenanceDepartment::id($this->company->id)]);
        foreach ($sites as $index => $site) {
            $user->assignedSites()->syncWithoutDetaching([
                $site->id => ['is_primary' => $index === 0, 'joined_at' => now()],
            ]);
        }

        return $user;
    }
}
