<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AssetStatusEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\IncidentTypeEnum;
use App\Enums\MediaTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\SafetyCategoryEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Asset;
use App\Models\AssetMedia;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Incident;
use App\Models\MaintenanceTask;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkPermit;
use App\Models\WorkPermitTask;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TenantScopingTest extends TestCase
{
    use RefreshDatabase;

    private const NAME = ['en' => 'Test record', 'ar' => 'Test record'];

    /** A 1x1 PNG, so the upload type check accepts the attachment. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    #[DataProvider('siteOwnedEndpoints')]
    public function test_object_access_requires_access_to_its_site(string $endpoint): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->createSite();
        $otherSite = $this->createSite();
        $this->signIn($site)->givePermissionTo([PermissionEnum::PPM_CREATE_PLAN, PermissionEnum::ASSETS_EDIT]);
        [$local, $localPayload] = $this->recordFor($endpoint, $site);
        [$foreign, $foreignPayload] = $this->recordFor($endpoint, $otherSite);
        $url = "/api/v1/{$endpoint}";

        $this->getJson("{$url}/{$local->id}")->assertOk();
        $this->getJson("{$url}/{$foreign->id}")->assertForbidden();
        $this->putJson("{$url}/{$foreign->id}", $localPayload)->assertForbidden();
        $this->deleteJson("{$url}/{$foreign->id}")->assertForbidden();
        $this->postJson($url, $foreignPayload)->assertForbidden();
        $this->assertModelExists($foreign);
    }

    public static function siteOwnedEndpoints(): array
    {
        return [
            'incidents' => ['incidents'],
            'checklists' => ['checklists'],
            'maintenance tasks' => ['maintenance-tasks'],
            'work permit tasks' => ['work-permit-tasks'],
            'asset media' => ['asset-media'],
        ];
    }

    public function test_incident_media_follows_the_incidents_site(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->createSite();
        $this->signIn($site);
        [$local] = $this->incident($site);
        [$external] = $this->incident($this->createSite());
        Storage::fake('tmp');
        Storage::fake('private');
        Storage::disk('tmp')->put('test-attachment.png', base64_decode(self::PNG));
        $media = ['media' => ['test-attachment.png']];

        $this->postJson("/api/v1/incidents/{$local->id}/media", $media)->assertCreated();
        $this->postJson("/api/v1/incidents/{$external->id}/media", $media)->assertForbidden();
        $this->assertDatabaseMissing('incident_media', ['incident_id' => $external->id]);
    }

    public function test_technician_options_require_access_to_the_site(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->createSite();
        $otherSite = $this->createSite();
        $this->signIn($site)->givePermissionTo(PermissionEnum::USERS_VIEW_LIST);

        $this->getJson("/api/v1/users/technicians?site_id={$site->id}")->assertOk();
        $this->getJson("/api/v1/users/technicians?site_id={$otherSite->id}")->assertForbidden();
    }

    public function test_company_export_uses_the_visible_company_scope(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->createSite();
        $otherSite = $this->createSite();
        $actor = $this->signIn($site);
        $url = '/api/v1/companies/export';

        $this->get($url)->assertForbidden();

        $actor->givePermissionTo(PermissionEnum::COMPANIES_VIEW_LIST);
        // IC-20: seeing the list is not exporting it.
        $this->get($url)->assertForbidden();

        $actor->givePermissionTo(PermissionEnum::COMPANIES_EXPORT);
        $response = $this->get($url)->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();

        try {
            $rows = IOFactory::load($path)->getActiveSheet()->toArray();
            $this->assertContains($site->company->name, array_merge(...$rows));
            $this->assertNotContains($otherSite->company->name, array_merge(...$rows));
        } finally {
            unlink($path);
        }
    }

    #[DataProvider('siteImportEndpoints')]
    public function test_import_requires_access_to_the_destination_site(string $endpoint): void
    {
        $this->seed(RolePermissionSeeder::class);
        Bus::fake();
        $actor = $this->signIn($this->createSite());
        $actor->givePermissionTo([
            PermissionEnum::ASSETS_IMPORT_BULK,
            PermissionEnum::INCIDENTS_IMPORT_BULK,
            PermissionEnum::PPM_CREATE_PLAN,
            PermissionEnum::SITES_EDIT,
            PermissionEnum::WORK_PERMITS_IMPORT_BULK,
        ]);

        $this->post("/api/v1/{$endpoint}/import", [
            'file' => UploadedFile::fake()->create('test.xlsx', 10),
            'site_id' => $this->createSite()->id,
        ], ['Accept' => 'application/json'])->assertForbidden();
        $this->assertDatabaseCount('import_batches', 0);
    }

    public static function siteImportEndpoints(): array
    {
        return array_map(
            static fn (string $endpoint) => [$endpoint],
            ['assets', 'buildings', 'checklists', 'floors', 'incidents', 'ppm-plans', 'units', 'work-permits'],
        );
    }

    private function recordFor(string $endpoint, Site $site): array
    {
        return match ($endpoint) {
            'incidents' => $this->incident($site),
            'checklists' => $this->checklist($site),
            'maintenance-tasks' => $this->maintenanceTask($site),
            'work-permit-tasks' => $this->workPermitTask($site),
            'asset-media' => $this->assetMedia($site),
        };
    }

    private function incident(Site $site): array
    {
        $data = [
            'site_id' => $site->id,
            'title' => 'Test incident',
            'type' => IncidentTypeEnum::INJURY,
            'classification' => IncidentClassificationEnum::PERSONNEL,
            'severity' => IncidentSeverityEnum::MINOR,
        ];

        $incident = Incident::query()->create($data + [
            'incident_number' => "TEST-INC-{$site->id}",
            'status' => IncidentStatusEnum::REPORTED,
        ]);

        return [$incident, $data];
    }

    private function checklist(Site $site): array
    {
        $asset = $this->asset($site);
        $data = ['site_id' => $site->id, 'asset_id' => $asset->id, 'name' => self::NAME, 'frequency' => FrequencyEnum::WEEKLY];

        return [Checklist::query()->create($data), $data];
    }

    private function maintenanceTask(Site $site): array
    {
        [$checklist] = $this->checklist($site);
        $data = ['checklist_id' => $checklist->id, 'name' => self::NAME];

        return [MaintenanceTask::query()->create($data), $data];
    }

    private function workPermitTask(Site $site): array
    {
        $permit = WorkPermit::query()->create([
            'site_id' => $site->id,
            'checklist_number' => "TEST-PERMIT-{$site->id}",
            'name' => 'Test permit',
            'category' => SafetyCategoryEnum::PRE_WORK,
        ]);
        $data = ['work_permit_id' => $permit->id, 'name' => self::NAME];

        return [WorkPermitTask::query()->create($data), $data];
    }

    private function assetMedia(Site $site): array
    {
        $asset = $this->asset($site);
        $data = [
            'asset_id' => $asset->id,
            'media_type' => MediaTypeEnum::IMAGE,
            'file_url' => 'fixture.png',
        ];

        return [AssetMedia::query()->create($data), $data];
    }

    private function asset(Site $site): Asset
    {
        return Asset::query()->create([
            'serial_number' => "TEST-ASSET-{$site->id}",
            'name' => self::NAME,
            'site_id' => $site->id,
            'status' => AssetStatusEnum::OPERATIONAL,
        ]);
    }

    private function createSite(): Site
    {
        $company = Company::query()->create([
            'name' => fake()->unique()->company(),
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => self::NAME,
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function signIn(Site $site): User
    {
        $admin = User::factory()->create([
            'company_id' => $site->company_id,
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        Sanctum::actingAs($admin);

        return $admin;
    }
}
