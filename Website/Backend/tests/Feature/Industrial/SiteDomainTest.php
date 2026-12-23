<?php

namespace Tests\Feature\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\SiteDomainEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Owner decisions (Dec 22) on the site domain (Facility / Industrial / Both):
 * - chosen when a site is created; none given means Facility;
 * - no Industrial asset on a Facility-only site, and a site with one can't become Facility-only;
 * - #11: a request's domain comes from its asset, otherwise from the site, and only a Both site
 *   with no asset asks; on a Hard department an Industrial request needs its asset, a Facility
 *   request does not (as in v2).
 */
class SiteDomainTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_a_site_gets_its_domain_at_creation_and_facility_when_none_is_given(): void
    {
        $company = Company::query()->create(['name' => 'Co', 'type' => \App\Enums\CompanyTypeEnum::CORPORATION]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $this->makeSite('Home')));

        $plain = $this->postJson('/api/v1/sites', [
            'company_id' => $company->id,
            'name' => ['en' => 'Mall', 'ar' => 'Mall'],
        ])->assertCreated();
        $this->assertSame(SiteDomainEnum::FACILITY, $plain->json('data.site_domain'));

        $plant = $this->postJson('/api/v1/sites', [
            'company_id' => $company->id,
            'name' => ['en' => 'Plant', 'ar' => 'Plant'],
            'site_domain' => SiteDomainEnum::BOTH,
        ])->assertCreated();
        $this->assertSame(SiteDomainEnum::BOTH, $plant->json('data.site_domain'));

        $this->postJson('/api/v1/sites', [
            'company_id' => $company->id,
            'name' => ['en' => 'Bad', 'ar' => 'Bad'],
            'site_domain' => 9,
        ])->assertStatus(422)->assertJsonValidationErrors('site_domain');
    }

    public function test_an_industrial_asset_is_refused_on_a_facility_only_site(): void
    {
        $facility = $this->makeSite('Mall', SiteDomainEnum::FACILITY);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $facility));

        $this->postJson('/api/v1/assets', $this->payload([
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => IndustrialLevelEnum::MACHINE,
        ]))->assertStatus(422)->assertJsonValidationErrors('asset_domain');

        // A Facility asset is fine there, as before.
        $this->postJson('/api/v1/assets', $this->payload())->assertSuccessful();

        // Turning a Facility asset into a machine there is refused too.
        $asset = $this->makeAsset($facility);
        $this->putJson('/api/v1/assets/'.$asset->id, [
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => IndustrialLevelEnum::MACHINE,
        ])->assertStatus(422)->assertJsonValidationErrors('asset_domain');
    }

    public function test_industrial_and_both_sites_take_machines_and_facility_assets(): void
    {
        foreach ([SiteDomainEnum::INDUSTRIAL, SiteDomainEnum::BOTH] as $domain) {
            $site = $this->makeSite('Plant '.$domain, $domain);
            Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

            $this->postJson('/api/v1/assets', $this->payload([
                'asset_domain' => AssetDomainEnum::INDUSTRIAL,
                'industrial_level' => IndustrialLevelEnum::MACHINE,
            ]))->assertSuccessful();
            // New industrial rules never touch Facility: a Facility asset fits an Industrial site.
            $this->postJson('/api/v1/assets', $this->payload())->assertSuccessful();
        }
    }

    public function test_a_site_with_machines_cant_become_facility_only(): void
    {
        $site = $this->makeSite('Plant', SiteDomainEnum::BOTH);
        $this->makeMachine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));

        $this->putJson('/api/v1/sites/'.$site->id, ['site_domain' => SiteDomainEnum::FACILITY])
            ->assertStatus(422)->assertJsonValidationErrors('site_domain');

        $this->putJson('/api/v1/sites/'.$site->id, ['site_domain' => SiteDomainEnum::INDUSTRIAL])->assertOk();
        $this->assertSame(SiteDomainEnum::INDUSTRIAL, (int) $site->fresh()->site_domain);

        // A site without machines can.
        $mall = $this->makeSite('Mall', SiteDomainEnum::BOTH);
        $this->putJson('/api/v1/sites/'.$mall->id, ['site_domain' => SiteDomainEnum::FACILITY])->assertOk();
    }

    public function test_a_request_takes_its_domain_from_the_asset_then_the_site(): void
    {
        $plant = $this->makeSite('Plant', SiteDomainEnum::INDUSTRIAL);
        $hard = $this->makeDepartment($plant);
        $machine = $this->makeMachine($plant);
        // A Facility asset on an Industrial site (requests take working Facility assets only).
        $pump = $this->makeAsset($plant, ['status' => \App\Enums\AssetStatusEnum::OPERATIONAL]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $plant));

        $this->postJson('/api/v1/corrective-work-orders', $this->request($hard->id, ['asset_id' => $machine->id]))->assertSuccessful();
        $this->assertSame(AssetDomainEnum::INDUSTRIAL, $this->lastDomain());

        $this->postJson('/api/v1/corrective-work-orders', $this->request($hard->id, ['asset_id' => $pump->id]))->assertSuccessful();
        $this->assertSame(AssetDomainEnum::FACILITY, $this->lastDomain());

        // No asset on an Industrial site, Hard department: the machine is needed.
        $this->postJson('/api/v1/corrective-work-orders', $this->request($hard->id))
            ->assertStatus(422)->assertJsonValidationErrors('asset_id');

        // A Soft department needs no asset; the request is Industrial from the site.
        $soft = $this->makeDepartment($plant, 'Cleaning', ServiceClassEnum::SOFT);
        $this->postJson('/api/v1/corrective-work-orders', $this->request($soft->id))->assertSuccessful();
        $this->assertSame(AssetDomainEnum::INDUSTRIAL, $this->lastDomain());
    }

    public function test_facility_requests_stay_as_in_v2(): void
    {
        $mall = $this->makeSite('Mall', SiteDomainEnum::FACILITY);
        $hard = $this->makeDepartment($mall);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER, $mall));

        // Hard department, no asset: still allowed on a Facility site.
        $this->postJson('/api/v1/corrective-work-orders', $this->request($hard->id))->assertSuccessful();
        $this->assertSame(AssetDomainEnum::FACILITY, $this->lastDomain());

        // A choice sent on a Facility site is not used: the site decides.
        $this->postJson('/api/v1/corrective-work-orders', $this->request($hard->id, ['request_domain' => AssetDomainEnum::INDUSTRIAL]))->assertSuccessful();
        $this->assertSame(AssetDomainEnum::FACILITY, $this->lastDomain());
    }

    public function test_only_a_both_site_with_no_asset_asks_for_the_domain(): void
    {
        $site = $this->makeSite('Plant', SiteDomainEnum::BOTH);
        $hard = $this->makeDepartment($site);
        $machine = $this->makeMachine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $this->postJson('/api/v1/corrective-work-orders', $this->request($hard->id))
            ->assertStatus(422)->assertJsonValidationErrors('request_domain');

        $this->postJson('/api/v1/corrective-work-orders', $this->request($hard->id, ['request_domain' => AssetDomainEnum::FACILITY]))->assertSuccessful();
        $this->assertSame(AssetDomainEnum::FACILITY, $this->lastDomain());

        $this->postJson('/api/v1/corrective-work-orders', $this->request($hard->id, ['request_domain' => AssetDomainEnum::INDUSTRIAL]))
            ->assertStatus(422)->assertJsonValidationErrors('asset_id');

        // With an asset, the asset decides and no choice is needed.
        $this->postJson('/api/v1/corrective-work-orders', $this->request($hard->id, ['asset_id' => $machine->id]))->assertSuccessful();
        $this->assertSame(AssetDomainEnum::INDUSTRIAL, $this->lastDomain());

        // The request form learns the site's domain from the asset options.
        $this->getJson('/api/v1/assets/options')->assertOk()->assertJsonPath('meta.site_domain', SiteDomainEnum::BOTH);
    }

    public function test_removing_the_machine_from_an_industrial_hard_request_is_refused(): void
    {
        $plant = $this->makeSite('Plant', SiteDomainEnum::INDUSTRIAL);
        $hard = $this->makeDepartment($plant);
        $machine = $this->makeMachine($plant);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SITE_MANAGER, $plant));

        $id = $this->postJson('/api/v1/corrective-work-orders', $this->request($hard->id, ['asset_id' => $machine->id]))
            ->assertSuccessful()->json('data.id');

        $this->putJson('/api/v1/corrective-work-orders/'.$id.'/machine', ['asset_id' => null])
            ->assertStatus(422)->assertJsonValidationErrors('asset_id');

        $other = $this->makeMachine($plant);
        $this->putJson('/api/v1/corrective-work-orders/'.$id.'/machine', ['asset_id' => $other->id])->assertOk();
        $this->assertSame($other->id, (int) WorkOrder::query()->find($id)->asset_id);
    }

    public function test_the_migration_keeps_sites_that_hold_machines_working(): void
    {
        $mall = $this->makeSite('Mall', SiteDomainEnum::FACILITY);
        $plant = $this->makeSite('Plant', SiteDomainEnum::FACILITY);
        $this->makeAsset($mall);
        $this->makeMachine($plant);

        // Only the data step: a schema change would end the test's transaction (MySQL).
        $migration = require database_path('migrations/2026_12_22_120000_add_site_domain_to_sites_table.php');
        $migration->markSitesThatHoldMachines();

        $this->assertSame(SiteDomainEnum::FACILITY, (int) Site::query()->find($mall->id)->site_domain);
        $this->assertSame(SiteDomainEnum::BOTH, (int) Site::query()->find($plant->id)->site_domain);
    }

    /** @return array<string, mixed> */
    private function request(int $departmentId, array $extra = []): array
    {
        return array_merge([
            'department_id' => $departmentId,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Something is wrong',
        ], $extra);
    }

    private function lastDomain(): ?int
    {
        $value = WorkOrder::query()->latest('id')->value('request_domain');

        return $value === null ? null : (int) $value;
    }
}
