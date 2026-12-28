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
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function test_a_signed_out_request_gets_401_also_when_it_does_not_ask_for_json(): void
    {
        $this->get('/api/v1/auth/profile')->assertUnauthorized()->assertJsonStructure(['message']);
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

    #[DataProvider('inactiveStatuses')]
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

    public function test_a_normal_sign_in_lasts_seven_days(): void
    {
        $minutes = (int) config('sanctum.default_expiration');
        $this->assertSame(60 * 24 * 7, $minutes);
        $user = $this->makeTechnician();
        $token = $this->login($user);

        $this->travel($minutes - 1)->minutes();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $token)->assertOk();

        $this->travel(2)->minutes();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $token)->assertUnauthorized();
    }

    public function test_remember_me_keeps_the_sign_in_for_thirty_days(): void
    {
        $minutes = (int) config('sanctum.expiration');
        $this->assertSame(60 * 24 * 30, $minutes);
        $user = $this->makeTechnician();
        $token = $this->login($user, remember: true);

        $this->travel(8)->days();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $token)->assertOk();

        $this->travel($minutes - 1 - 8 * 24 * 60)->minutes();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $token)->assertOk();

        $this->travel(2)->minutes();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $token)->assertUnauthorized();
    }

    public function test_remember_must_be_true_or_false(): void
    {
        $user = $this->makeTechnician();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD, 'remember' => 'forever'])
            ->assertUnprocessable();
    }

    public function test_remembered_sign_ins_are_still_signed_out_by_suspension_and_password_change(): void
    {
        $user = $this->makeTechnician();
        $phone = $this->login($user, remember: true);
        $laptop = $this->login($user, remember: true);

        $this->requestWithToken('POST', '/api/v1/auth/change-password', $laptop, [
            'current_password' => self::PASSWORD,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertOk();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $phone)->assertUnauthorized();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $laptop)->assertOk();

        $user->refresh()->update(['status' => UserStatusEnum::SUSPENDED]);
        $this->assertSame(0, PersonalAccessToken::query()->where('tokenable_id', $user->id)->count());
    }

    public function test_a_token_made_before_remember_me_gets_the_normal_length(): void
    {
        $user = $this->makeTechnician();
        $token = $user->createToken('Old phone', ['licensed']);
        $this->assertNull($token->accessToken->expires_at);

        $this->travel((int) config('sanctum.default_expiration') - 1)->minutes();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $token->plainTextToken)->assertOk();

        $this->travel(2)->minutes();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $token->plainTextToken)->assertUnauthorized();
    }

    public function test_security_overview_lists_only_sessions_that_still_work(): void
    {
        $user = $this->makeTechnician();
        $old = $user->createToken('Old phone', ['licensed']);
        $old->accessToken->forceFill(['created_at' => now()->subMinutes((int) config('sanctum.default_expiration') + 1)])->save();
        $remembered = $this->login($user, remember: true);
        $this->login($user);
        $this->travel(8)->days();
        $current = $this->login($user);

        $sessions = $this->requestWithToken('GET', '/api/v1/auth/security-overview', $current)->assertOk()->json('active_sessions');

        // Left: this device and the 30-day sign-in. Gone: the old token and the 7-day sign-in.
        $this->assertCount(2, $sessions);
        $this->assertSame(
            collect([PersonalAccessToken::findToken($current)->id, PersonalAccessToken::findToken($remembered)->id])->sort()->values()->all(),
            collect($sessions)->pluck('token_id')->sort()->values()->all(),
        );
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

    private function login(User $user, bool $remember = false): string
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD, 'remember' => $remember])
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
