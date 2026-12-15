<?php

namespace Tests\Feature;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * P1-14 (SEC-07): tokens expire, and are revoked on suspension, deactivation,
 * password change and password reset.
 */
class ApiTokenLifetimeTest extends TestCase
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

    public function test_password_change_signs_out_other_devices_and_keeps_this_one(): void
    {
        $user = $this->makeTechnician();
        $otherDevice = $this->login($user);
        $thisDevice = $this->login($user);

        $this->requestWithToken('POST', '/api/v1/auth/change-password', $thisDevice, [
            'current_password' => self::PASSWORD,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertOk();

        $this->requestWithToken('GET', '/api/v1/auth/profile', $otherDevice)->assertUnauthorized();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $thisDevice)->assertOk();
        $this->assertNull(PersonalAccessToken::findToken($otherDevice));
    }

    public function test_password_reset_revokes_every_token(): void
    {
        $user = $this->makeTechnician();
        $first = $this->login($user);
        $second = $this->login($user);
        $user->forceFill([
            'password_reset_token' => Hash::make('example-reset-token'),
            'password_reset_token_expires_at' => now()->addMinutes(15),
        ])->save();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'reset_token' => 'example-reset-token',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertOk();

        $this->requestWithToken('GET', '/api/v1/auth/profile', $first)->assertUnauthorized();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $second)->assertUnauthorized();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_admin_setting_a_new_password_revokes_the_users_tokens(): void
    {
        $user = $this->makeTechnician();
        $token = $this->login($user);
        $admin = $this->makeSuperAdmin();
        $adminToken = $admin->createToken('auth-token', ['licensed'])->plainTextToken;

        $user->forceFill(['password' => self::NEW_PASSWORD])->save();

        $this->requestWithToken('GET', '/api/v1/auth/profile', $token)->assertUnauthorized();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $adminToken)->assertOk();
    }

    /**
     * @dataProvider inactiveStatuses
     */
    public function test_suspending_or_deactivating_a_user_revokes_every_token(int $status): void
    {
        $user = $this->makeTechnician();
        $first = $this->login($user);
        $second = $this->login($user);
        $admin = $this->makeSuperAdmin();
        $adminToken = $admin->createToken('auth-token', ['licensed'])->plainTextToken;

        $this->requestWithToken('PATCH', "/api/v1/users/{$user->id}/status", $adminToken, ['status' => $status])->assertOk();

        $this->requestWithToken('GET', '/api/v1/auth/profile', $first)->assertUnauthorized();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $second)->assertUnauthorized();
        $this->assertSame(0, $user->tokens()->count());
        $this->requestWithToken('GET', '/api/v1/auth/profile', $adminToken)->assertOk();
    }

    public static function inactiveStatuses(): array
    {
        return [
            'suspended' => [UserStatusEnum::SUSPENDED],
            'deactivated' => [UserStatusEnum::INACTIVE],
        ];
    }

    public function test_a_token_of_a_user_who_is_no_longer_active_is_refused_even_if_it_was_not_deleted(): void
    {
        $user = $this->makeTechnician();
        $token = $this->login($user);

        // A change that skips model events, such as a direct database update.
        DB::table('users')->where('id', $user->id)->update(['status' => UserStatusEnum::SUSPENDED]);

        $this->requestWithToken('GET', '/api/v1/auth/profile', $token)->assertUnauthorized();
    }

    public function test_tokens_expire_after_the_configured_lifetime(): void
    {
        $minutes = (int) config('sanctum.expiration');
        $this->assertGreaterThan(0, $minutes);
        $user = $this->makeTechnician();
        $token = $this->login($user);

        $this->travel($minutes - 1)->minutes();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $token)->assertOk();

        $this->travel(2)->minutes();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $token)->assertUnauthorized();
    }

    public function test_security_overview_lists_only_sessions_that_still_work(): void
    {
        $user = $this->makeTechnician();
        $old = $user->createToken('Old phone', ['licensed']);
        $old->accessToken->forceFill(['created_at' => now()->subMinutes((int) config('sanctum.expiration') + 1)])->save();
        $current = $this->login($user);

        $sessions = $this->requestWithToken('GET', '/api/v1/auth/security-overview', $current)->assertOk()->json('active_sessions');

        $this->assertCount(1, $sessions);
        $this->assertTrue($sessions[0]['is_current']);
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

    private function makeSuperAdmin(): User
    {
        $admin = User::factory()->create(['status' => UserStatusEnum::ACTIVE]);
        $admin->assignRole(UserRoleEnum::SUPER_ADMIN);

        return $admin;
    }

    private function login(User $user): string
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('two_factor_required', false)
            ->json('token');
    }

    private function requestWithToken(string $method, string $path, string $token, array $body = []): TestResponse
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->json($method, $path, $body, ['Authorization' => 'Bearer '.$token]);
    }
}
