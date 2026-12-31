<?php

namespace Tests\Feature\Api;

use App\Enums\AssetStatusEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** A7 (docs/v2/API-STANDARDS.md): which app versions we accept, and which of them read the standard replies. */
class AppVersionTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = ['X-Client' => 'mobile'];

    private const NEW = ['X-Client' => 'mobile', 'X-App-Version' => '1.2.10'];

    /** @param  array<string, string>  $headers */
    #[DataProvider('callers')]
    public function test_an_app_older_than_the_lowest_version_is_asked_to_update(string $lowest, array $headers, bool $refused): void
    {
        config(['api.lowest_app_version' => $lowest]);

        $reply = $this->postJson('/api/v1/auth/login', [], ['Accept-Language' => 'ar', ...$headers]);

        if ($refused) {
            $reply->assertStatus(426)->assertExactJson([
                'message' => trans('messages.app.update_required', [], 'ar'),
                'code' => 'app_update_required',
            ]);
        } else {
            $this->assertNotSame(426, $reply->status());
        }
    }

    public static function callers(): array
    {
        return [
            'any version is accepted at first' => ['', self::OLD, false],
            'the version itself' => ['1.2.10', self::NEW, false],
            'a newer one, compared as numbers' => ['1.2.9', self::NEW, false],
            'an older one' => ['1.3', self::NEW, true],
            'a build that sends no version' => ['1.2.0', self::OLD, true],
            'a build that does not say who it is' => ['1.2.0', ['User-Agent' => 'Dart/3.9 (dart:io)'], true],
            'a version that is no version' => ['1.2.0', ['X-Client' => 'mobile', 'X-App-Version' => 'latest'], true],
            'the web' => ['1.2.0', ['X-Client' => 'web'], false],
        ];
    }

    public function test_pictures_open_whatever_loads_them(): void
    {
        config(['api.lowest_app_version' => '1.2.0']);

        $this->assertNotSame(426, $this->get('/api/v1/media/file', ['User-Agent' => 'Dart/3.9 (dart:io)'])->status());
    }

    public function test_an_app_that_sends_its_version_gets_the_standard_replies_and_an_older_one_the_old(): void
    {
        [$user, $asset] = $this->someoneWithAnAsset();
        Sanctum::actingAs($user, ['*']);

        $scan = fn (array $headers, string $code) => $this->postJson('/api/v1/assets/scan-qr', ['asset_id' => $code], $headers);

        $scan(self::OLD, 'nothing')->assertOk()->assertJsonPath('success', false);
        $scan(self::NEW, 'nothing')->assertStatus(422)->assertExactJson(['message' => 'Asset not found for scanned QR code.']);
        $scan([...self::NEW, 'Accept-Language' => 'ar'], 'nothing')->assertStatus(422)
            ->assertJsonPath('message', __('Asset not found for scanned QR code.', [], 'ar'));

        $scan(self::OLD, $asset->serial_number)->assertOk()
            ->assertJsonPath('maintenance_schedule.last_maintenance.date', 'December 1, 2026');
        $scan(self::NEW, $asset->serial_number)->assertOk()
            ->assertJsonPath('data.maintenance_schedule.last_maintenance.date', '2026-12-01')
            ->assertJsonPath('data.asset_info.asset_id', $asset->serial_number);

        $time = fn (array $headers) => $this->getJson("/api/v1/assets/{$asset->id}", $headers)->assertOk()->json('data.created_at');
        $this->assertSame('2026-12-30 13:06:01', $time(self::OLD));
        $this->assertStringStartsWith('2026-12-30T13:06:01+', $time(self::NEW));
    }

    /** @return array{User, Asset} */
    private function someoneWithAnAsset(): array
    {
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create(['name' => 'Company', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create(['company_id' => $company->id, 'name' => ['en' => 'Site', 'ar' => 'موقع'], 'status' => SiteStatusEnum::ACTIVE]);
        $user = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        $asset = Asset::query()->create([
            'serial_number' => 'QR-1', 'name' => ['en' => 'Pump', 'ar' => 'مضخة'], 'site_id' => $site->id,
            'status' => AssetStatusEnum::OPERATIONAL, 'last_maintenance_date' => '2026-12-01',
        ]);
        $asset->forceFill(['created_at' => '2026-12-30 13:06:01'])->save();

        return [$user, $asset];
    }
}
