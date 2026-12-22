<?php

namespace Tests\Feature\Auth;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Company;
use App\Models\DeviceToken;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * P1-21 (API-18): a push device token belongs to a signed-in device and is removed
 * when that device signs out, when the user's sessions are revoked, and when it
 * has not been used for a long time.
 */
class DeviceTokenLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Example password for tests';

    private const NEW_PASSWORD = 'Another example password';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_logout_removes_this_devices_push_token_only(): void
    {
        $user = $this->makeTechnician();
        $phone = $this->login($user, 'phone-token');
        $this->login($user, 'tablet-token');
        $this->assertSame('tablet-token', $user->fresh()->fcm_token);

        $this->requestWithToken('POST', '/api/v1/auth/logout', $phone, [], ['X-FCM-Token' => 'phone-token'])->assertOk();

        $this->assertDatabaseMissing('device_tokens', ['token' => 'phone-token']);
        $this->assertDatabaseHas('device_tokens', ['token' => 'tablet-token', 'user_id' => $user->id, 'deleted_at' => null]);
    }

    public function test_logout_takes_the_token_in_the_body_and_clears_the_old_single_token(): void
    {
        $user = $this->makeTechnician();
        $session = $this->login($user, 'phone-token');
        $this->assertSame('phone-token', $user->fresh()->fcm_token);

        $this->requestWithToken('POST', '/api/v1/auth/logout', $session, ['device_token' => 'phone-token'])->assertOk();

        $this->assertDatabaseMissing('device_tokens', ['token' => 'phone-token']);
        $this->assertNull($user->fresh()->fcm_token);
    }

    public function test_logout_cannot_remove_another_users_device(): void
    {
        $owner = $this->makeTechnician();
        $this->login($owner, 'owner-token');
        $other = $this->makeTechnician();
        $session = $this->login($other);

        $this->requestWithToken('POST', '/api/v1/auth/logout', $session, ['device_token' => 'owner-token'])->assertOk();

        $this->assertDatabaseHas('device_tokens', ['token' => 'owner-token', 'user_id' => $owner->id]);
    }

    public function test_a_removed_token_can_be_registered_again(): void
    {
        $user = $this->makeTechnician();
        $session = $this->login($user);
        $body = ['token' => 'phone-token', 'platform' => 'android', 'device_name' => 'Pixel'];

        $this->requestWithToken('POST', '/api/v1/auth/device-tokens', $session, $body)->assertOk();
        $this->requestWithToken('DELETE', '/api/v1/auth/device-tokens', $session, ['token' => 'phone-token'])->assertOk();
        $this->assertSame(0, DeviceToken::withTrashed()->where('token', 'phone-token')->count());

        $this->requestWithToken('POST', '/api/v1/auth/device-tokens', $session, $body)->assertOk();
        $this->assertDatabaseHas('device_tokens', ['token' => 'phone-token', 'user_id' => $user->id, 'platform' => 'android', 'device_name' => 'Pixel', 'deleted_at' => null]);
    }

    public function test_a_token_left_soft_deleted_by_older_code_is_brought_back_on_register(): void
    {
        $user = $this->makeTechnician();
        $old = DeviceToken::query()->create(['user_id' => $user->id, 'token' => 'phone-token']);
        $old->delete();

        $session = $this->login($user);
        $this->requestWithToken('POST', '/api/v1/auth/device-tokens', $session, ['token' => 'phone-token'])->assertOk();

        $this->assertSame(1, DeviceToken::query()->where('token', 'phone-token')->where('user_id', $user->id)->count());
    }

    public function test_a_device_that_signs_in_as_someone_else_stops_getting_the_first_users_pushes(): void
    {
        $first = $this->makeTechnician();
        $this->login($first, 'shared-token');
        $second = $this->makeTechnician();

        $this->login($second, 'shared-token');

        $this->assertDatabaseHas('device_tokens', ['token' => 'shared-token', 'user_id' => $second->id]);
        $this->assertSame(1, DeviceToken::withTrashed()->where('token', 'shared-token')->count());
        $this->assertNull($first->fresh()->fcm_token);
        $this->assertSame('shared-token', $second->fresh()->fcm_token);
    }

    public function test_suspending_a_user_removes_all_their_devices(): void
    {
        $user = $this->makeTechnician();
        $this->login($user, 'phone-token');
        $this->login($user, 'tablet-token');

        $user->forceFill(['status' => UserStatusEnum::SUSPENDED])->save();

        $this->assertSame(0, DeviceToken::withTrashed()->where('user_id', $user->id)->count());
        $this->assertNull($user->fresh()->fcm_token);
    }

    public function test_changing_your_own_password_keeps_this_devices_push_token(): void
    {
        $user = $this->makeTechnician();
        $this->login($user, 'tablet-token');
        $phone = $this->login($user, 'phone-token');

        $this->requestWithToken('POST', '/api/v1/auth/change-password', $phone, [
            'current_password' => self::PASSWORD,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ], ['X-FCM-Token' => 'phone-token'])->assertOk();

        $this->assertDatabaseHas('device_tokens', ['token' => 'phone-token', 'user_id' => $user->id]);
        $this->assertDatabaseMissing('device_tokens', ['token' => 'tablet-token']);
        $this->assertSame('phone-token', $user->fresh()->fcm_token);
    }

    public function test_an_admin_setting_a_new_password_removes_all_devices(): void
    {
        $user = $this->makeTechnician();
        $this->login($user, 'phone-token');

        $user->forceFill(['password' => self::NEW_PASSWORD])->save();

        $this->assertSame(0, DeviceToken::withTrashed()->where('user_id', $user->id)->count());
        $this->assertNull($user->fresh()->fcm_token);
    }

    public function test_prune_removes_tokens_unused_for_sixty_days(): void
    {
        $user = $this->makeTechnician();
        $stale = DeviceToken::query()->create(['user_id' => $user->id, 'token' => 'stale-token', 'last_used_at' => now()->subDays(61)]);
        $fresh = DeviceToken::query()->create(['user_id' => $user->id, 'token' => 'fresh-token', 'last_used_at' => now()->subDays(59)]);
        $neverUsed = DeviceToken::query()->create(['user_id' => $user->id, 'token' => 'never-used-token']);
        DeviceToken::query()->whereKey($neverUsed->id)->update(['updated_at' => now()->subDays(90)]);
        $trashed = DeviceToken::query()->create(['user_id' => $user->id, 'token' => 'trashed-token', 'last_used_at' => now()]);
        $trashed->delete();

        $this->artisan('device-tokens:prune')->expectsOutput('Removed 3 device token(s).')->assertSuccessful();

        $this->assertSame(['fresh-token'], DeviceToken::withTrashed()->pluck('token')->all());
        $this->assertTrue($fresh->exists);
        $this->assertNotNull($stale->id);
    }

    public function test_prune_is_scheduled_daily(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'device-tokens:prune'));

        $this->assertCount(1, $events);
        $this->assertSame('15 2 * * *', $events->first()->expression);
    }

    private function makeTechnician(): User
    {
        $company = Company::query()->create([
            'name' => 'Test company',
            'type' => CompanyTypeEnum::CORPORATION,
            'two_factor_required' => false,
        ]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Test site', 'ar' => 'Test site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $user = User::factory()->create([
            'current_site_id' => $site->id,
            'password' => self::PASSWORD,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole(UserRoleEnum::TECHNICIAN);

        return $user;
    }

    private function login(User $user, ?string $deviceToken = null): string
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $headers = $deviceToken ? ['X-FCM-Token' => $deviceToken, 'X-Platform' => 'android'] : [];

        return $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD], $headers)
            ->assertOk()
            ->assertJsonPath('two_factor_required', false)
            ->json('token');
    }

    private function requestWithToken(string $method, string $path, string $token, array $body = [], array $headers = []): TestResponse
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->json($method, $path, $body, ['Authorization' => 'Bearer '.$token] + $headers);
    }
}
