<?php

namespace Tests\Feature\Media;

use App\Enums\AssetStatusEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\MediaTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Asset;
use App\Models\AssetMedia;
use App\Models\Company;
use App\Models\Incident;
use App\Models\IncidentMedia;
use App\Models\Site;
use App\Models\User;
use App\Services\MediaService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-13 (Should): attachments live on a private disk and are only reachable
 * through short-lived signed links.
 */
class PrivateMediaTest extends TestCase
{
    use RefreshDatabase;

    private const NAME = ['en' => 'Test record', 'ar' => 'Test record'];

    /** A 1x1 PNG. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('tmp');
        Storage::fake('public');
        Storage::fake(MediaService::PRIVATE_DISK);
    }

    public function test_an_incident_photo_goes_to_the_private_disk_and_opens_through_a_signed_link(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->createSite();
        $this->signIn($site);
        $incident = $this->incident($site);
        Storage::disk('tmp')->put('upload/photo.png', $this->png());

        $this->postJson("/api/v1/incidents/{$incident->id}/media", ['media' => ['upload/photo.png']])
            ->assertSuccessful();

        $stored = (string) IncidentMedia::query()->where('incident_id', $incident->id)->value('file_url');
        $this->assertMatchesRegularExpression("#^incidents/{$incident->id}/[A-Za-z0-9]{40}\\.png$#", $stored);
        Storage::disk(MediaService::PRIVATE_DISK)->assertExists($stored);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $url = MediaService::fileUrl($stored);
        $this->assertStringContainsString('/api/v1/media/file?', $url);
        $this->assertStringContainsString('signature=', $url);

        $response = $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($this->png(), $response->streamedContent());
    }

    public function test_a_changed_or_expired_link_is_refused(): void
    {
        Storage::disk(MediaService::PRIVATE_DISK)->put('incidents/1/a.png', $this->png());
        Storage::disk(MediaService::PRIVATE_DISK)->put('incidents/2/b.png', $this->png());
        $url = MediaService::signedUrl('incidents/1/a.png');

        $this->get(str_replace('incidents%2F1%2Fa.png', 'incidents%2F2%2Fb.png', $url))->assertForbidden();
        $this->get(str_replace('signature=', 'signature=0', $url))->assertForbidden();
        $this->get('/api/v1/media/file?path=incidents%2F1%2Fa.png')->assertForbidden();

        $this->travel(31)->minutes();
        $this->get($url)->assertForbidden();
    }

    public function test_a_signed_link_serves_only_attachment_folders(): void
    {
        Storage::disk(MediaService::PRIVATE_DISK)->put('secrets.txt', 'not an attachment');

        foreach (['secrets.txt', 'incidents/../secrets.txt', 'incidents/1/missing.png'] as $path) {
            $relative = URL::temporarySignedRoute('media.file', now()->addMinutes(5), ['path' => $path], false);
            $this->get($relative)->assertNotFound();
        }
    }

    public function test_a_link_sent_back_keeps_its_path_and_another_records_file_is_refused(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->createSite();
        $this->signIn($site);
        $own = $this->incident($site, 'OWN');
        $other = $this->incident($site, 'OTHER');
        Storage::disk(MediaService::PRIVATE_DISK)->put("incidents/{$own->id}/kept.png", $this->png());
        Storage::disk(MediaService::PRIVATE_DISK)->put("incidents/{$other->id}/theirs.png", $this->png());

        $this->postJson("/api/v1/incidents/{$own->id}/media", [
            'media' => [MediaService::signedUrl("incidents/{$own->id}/kept.png")],
        ])->assertSuccessful();
        $this->assertDatabaseHas('incident_media', ['incident_id' => $own->id, 'file_url' => "incidents/{$own->id}/kept.png"]);

        $this->postJson("/api/v1/incidents/{$own->id}/media", [
            'media' => [MediaService::signedUrl("incidents/{$other->id}/theirs.png")],
        ])->assertUnprocessable()->assertJsonValidationErrors('media');
        $this->assertDatabaseMissing('incident_media', ['incident_id' => $own->id, 'file_url' => "incidents/{$other->id}/theirs.png"]);
    }

    public function test_files_not_moved_yet_keep_their_public_link(): void
    {
        $base = rtrim((string) config('app.url'), '/');

        $this->assertSame($base.'/storage/assets/1/old.png', MediaService::fileUrl('https://old-host.example/storage/assets/1/old.png'));
        $this->assertSame('https://cdn.example/photo.png', MediaService::fileUrl('https://cdn.example/photo.png'));
    }

    public function test_the_release_command_moves_public_files_and_stores_their_paths(): void
    {
        $site = $this->createSite();
        $asset = $this->asset($site);
        $incident = $this->incident($site);
        $assetPath = "assets/{$asset->id}/old.png";
        $incidentPath = "incidents/{$incident->id}/old.png";
        Storage::disk('public')->put($assetPath, $this->png());
        Storage::disk('public')->put($incidentPath, $this->png());

        $assetMedia = AssetMedia::query()->create([
            'asset_id' => $asset->id,
            'media_type' => MediaTypeEnum::IMAGE,
            'file_url' => $assetPath,
        ]);
        $incidentMedia = IncidentMedia::query()->create([
            'incident_id' => $incident->id,
            'file_url' => "http://legacy-host.example/storage/{$incidentPath}",
        ]);
        $external = IncidentMedia::query()->create([
            'incident_id' => $incident->id,
            'file_url' => 'https://cdn.example/photo.png',
        ]);

        $this->artisan('media:move-to-private', ['--dry-run' => true])->assertSuccessful();
        Storage::disk('public')->assertExists([$assetPath, $incidentPath]);
        $this->assertSame([], Storage::disk(MediaService::PRIVATE_DISK)->allFiles());
        $this->assertSame("http://legacy-host.example/storage/{$incidentPath}", $incidentMedia->fresh()->file_url);

        $this->artisan('media:move-to-private')->assertSuccessful();
        Storage::disk(MediaService::PRIVATE_DISK)->assertExists([$assetPath, $incidentPath]);
        Storage::disk('public')->assertMissing([$assetPath, $incidentPath]);
        $this->assertSame($assetPath, $assetMedia->fresh()->file_url);
        $this->assertSame($incidentPath, $incidentMedia->fresh()->file_url);
        $this->assertSame('https://cdn.example/photo.png', $external->fresh()->file_url);

        // A second run changes nothing.
        $this->artisan('media:move-to-private')->assertSuccessful();
        $this->assertSame($incidentPath, $incidentMedia->fresh()->file_url);
    }

    private function png(): string
    {
        return (string) base64_decode(self::PNG);
    }

    private function incident(Site $site, string $suffix = 'A'): Incident
    {
        return Incident::query()->create([
            'site_id' => $site->id,
            'title' => 'Test incident',
            'type' => 'Test type',
            'classification' => IncidentClassificationEnum::PERSONNEL,
            'severity' => IncidentSeverityEnum::MINOR,
            'incident_number' => "TEST-INC-{$site->id}-{$suffix}",
            'status' => IncidentStatusEnum::REPORTED,
        ]);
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
