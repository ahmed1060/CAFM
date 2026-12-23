<?php

namespace Tests\Feature;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Mail\TwoFactorOtpMail;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Example password for tests';

    public function test_pending_token_can_only_finish_the_challenge_or_sign_out(): void
    {
        Mail::fake();
        $user = $this->makeUser();
        $pushHeaders = ['X-FCM-Token' => 'test-device-token'];
        $pending = $this->login($user, $pushHeaders)->assertJsonPath('two_factor_required', true)->json('token');
        $this->assertDatabaseMissing('device_tokens', ['token' => 'test-device-token']);
        $this->assertSame(['2fa:pending'], PersonalAccessToken::findToken($pending)->abilities);
        $this->requestWithToken('GET', '/api/v1/auth/profile', $pending)->assertForbidden();
        $this->requestWithToken('GET', '/api/v1/assets', $pending)->assertForbidden();
        $this->requestWithToken('POST', '/broadcasting/auth', $pending)->assertForbidden();

        $verified = $this->requestWithToken('POST', '/api/v1/auth/2fa/verify', $pending, ['code' => $this->code()], $pushHeaders)
            ->assertOk()->assertJsonPath('two_factor_required', false)->json('token');
        $this->assertNotSame($pending, $verified);
        $this->assertDatabaseHas('device_tokens', ['token' => 'test-device-token', 'user_id' => $user->id]);
        $this->requestWithToken('GET', '/api/v1/auth/profile', $verified)->assertOk();
        $this->requestWithToken('GET', '/api/v1/assets', $verified)->assertOk();
        $this->requestWithToken('POST', '/api/v1/auth/2fa/verify', $pending, ['code' => $this->code()])->assertUnauthorized();
        $this->requestWithToken('POST', '/api/v1/auth/2fa/send', $verified)->assertForbidden();

        $nextPending = $this->login($user)->json('token');
        $this->requestWithToken('POST', '/api/v1/auth/logout', $nextPending)->assertOk();
        $this->assertNull(PersonalAccessToken::findToken($nextPending));
        $this->requestWithToken('GET', '/api/v1/auth/profile', $verified)->assertOk();
    }

    public function test_attempt_limit_applies_to_the_account_across_resends_and_logins(): void
    {
        Mail::fake();
        $user = $this->makeUser();
        $pending = $this->login($user)->json('token');
        $wrongCode = $this->code() === '100000' ? '100001' : '100000';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->requestWithToken('POST', '/api/v1/auth/2fa/verify', $pending, ['code' => $wrongCode])->assertUnprocessable();
        }
        $this->requestWithToken('POST', '/api/v1/auth/2fa/verify', $pending, ['code' => $wrongCode])->assertTooManyRequests();
        $this->requestWithToken('POST', '/api/v1/auth/2fa/send', $pending)->assertTooManyRequests();

        $this->travel(1)->minutes();
        $this->travel(1)->seconds();
        $this->requestWithToken('POST', '/api/v1/auth/2fa/send', $pending)->assertOk();
        $newPending = $this->login($user)->json('token');
        $this->requestWithToken('POST', '/api/v1/auth/2fa/verify', $newPending, ['code' => $this->code()])->assertTooManyRequests();
    }

    public function test_expired_code_and_expired_pending_token_are_rejected(): void
    {
        Mail::fake();
        $pending = $this->login($this->makeUser())->json('token');
        $this->travel(11)->minutes();
        $this->requestWithToken('POST', '/api/v1/auth/2fa/verify', $pending, ['code' => $this->code()])->assertUnprocessable();
        $this->travel(5)->minutes();
        $this->requestWithToken('POST', '/api/v1/auth/2fa/send', $pending)->assertUnauthorized();
    }

    public function test_legacy_tokens_require_a_new_sign_in_only_for_roles_subject_to_two_factor(): void
    {
        Mail::fake();
        $user = $this->makeUser();
        $user->forceFill(['two_factor_verified_at' => now()])->save();
        $legacy = $user->createToken('auth-token', ['licensed'])->plainTextToken;
        $this->requestWithToken('GET', '/api/v1/auth/profile', $legacy)->assertUnauthorized();
        $this->requestWithToken('POST', '/api/v1/auth/2fa/send', $legacy)->assertForbidden();

        $user->syncRoles(UserRoleEnum::TECHNICIAN);
        $this->requestWithToken('GET', '/api/v1/auth/profile', $legacy)->assertOk();
        $token = $this->login($user)->assertJsonPath('two_factor_required', false)->json('token');
        $this->requestWithToken('GET', '/api/v1/auth/profile', $token)->assertOk();
        Mail::assertNothingQueued();
    }

    public function test_remember_me_survives_the_code_step(): void
    {
        $user = $this->makeUser();
        Mail::fake();

        $pending = $this->login($user, [], remember: true)->assertJsonPath('two_factor_required', true)->json('token');
        $verified = $this->requestWithToken('POST', '/api/v1/auth/2fa/verify', $pending, ['code' => $this->code()])
            ->assertOk()->json('token');
        $plain = $this->login($user)->json('token');
        $normal = $this->requestWithToken('POST', '/api/v1/auth/2fa/verify', $plain, ['code' => $this->code()])
            ->assertOk()->json('token');

        $this->travel(8)->days();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $verified)->assertOk();
        $this->requestWithToken('GET', '/api/v1/auth/profile', $normal)->assertUnauthorized();
    }

    public function test_company_admin_without_a_current_site_still_needs_the_code(): void
    {
        Mail::fake();
        $admin = $this->makeUser();
        $admin->syncRoles(UserRoleEnum::ADMIN);
        $companyId = Site::query()->findOrFail($admin->current_site_id)->company_id;

        // Their own company requires 2FA and they have no current site.
        $admin->forceFill(['current_site_id' => null, 'company_id' => $companyId])->save();
        $this->login($admin)->assertJsonPath('two_factor_required', true);
        $legacy = $admin->createToken('auth-token', ['licensed'])->plainTextToken;
        $this->requestWithToken('GET', '/api/v1/auth/profile', $legacy)->assertUnauthorized();

        // Older admin accounts have no company recorded: their sites' company decides.
        $site = Site::query()->where('company_id', $companyId)->firstOrFail();
        $admin->forceFill(['company_id' => null])->save();
        $admin->assignedSites()->syncWithoutDetaching([$site->id => ['is_primary' => true, 'joined_at' => now()]]);
        $this->login($admin)->assertJsonPath('two_factor_required', true);

        // A company that doesn't require it still signs in without a code.
        Company::query()->whereKey($companyId)->update(['two_factor_required' => false]);
        $this->login($admin)->assertJsonPath('two_factor_required', false);
    }

    private function makeUser(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create([
            'name' => 'Test company',
            'type' => CompanyTypeEnum::CORPORATION,
            'two_factor_required' => true,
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
        $user->assignRole(UserRoleEnum::SUPERVISOR);

        return $user;
    }

    private function login(User $user, array $headers = [], bool $remember = false): TestResponse
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD, 'remember' => $remember], $headers)->assertOk();
    }

    private function requestWithToken(string $method, string $path, string $token, array $body = [], array $headers = []): TestResponse
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->json($method, $path, $body, ['Authorization' => 'Bearer '.$token, ...$headers]);
    }

    private function code(): string
    {
        return Mail::queued(TwoFactorOtpMail::class)->last()->code;
    }
}
