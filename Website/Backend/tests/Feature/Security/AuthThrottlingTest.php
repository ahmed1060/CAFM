<?php

namespace Tests\Feature\Security;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Mail\ForgotPasswordResetLinkMail;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * SEC-14: per-account limits on sign-in and password reset, and a per-IP limit on the auth routes.
 * SEC-15: the public site list for sign-up names no managers.
 */
class AuthThrottlingTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Example password for tests';

    public function test_wrong_passwords_lock_the_account_for_that_ip_only(): void
    {
        $user = $this->makeUser();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->login($user->email, 'wrong password', '10.0.0.1')->assertUnprocessable();
        }

        // Even the right password waits now, from that address.
        $this->login($user->email, self::PASSWORD, '10.0.0.1')->assertTooManyRequests()->assertHeader('Retry-After');
        // The owner signing in from elsewhere isn't locked out by someone else's guesses.
        $this->login($user->email, self::PASSWORD, '10.0.0.2')->assertOk();

        $this->travel(16)->minutes();
        $this->login($user->email, self::PASSWORD, '10.0.0.1')->assertOk();
    }

    public function test_guesses_spread_over_many_ips_lock_the_account(): void
    {
        $user = $this->makeUser();

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $this->login($user->email, 'wrong password', '10.0.1.'.$attempt)->assertUnprocessable();
        }

        $this->login($user->email, self::PASSWORD, '10.0.2.1')->assertTooManyRequests();
    }

    public function test_unknown_emails_get_the_same_limit(): void
    {
        $this->makeUser();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->login('nobody@example.test', 'wrong password', '10.0.0.3')->assertUnprocessable();
        }

        $this->login('nobody@example.test', 'wrong password', '10.0.0.3')->assertTooManyRequests();
    }

    public function test_reset_emails_are_limited_per_address(): void
    {
        Mail::fake();
        $user = $this->makeUser();

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->fromIp('10.0.3.'.$attempt)->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        }

        $this->fromIp('10.0.3.9')->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertTooManyRequests();
        Mail::assertQueued(ForgotPasswordResetLinkMail::class, 3);
    }

    public function test_wrong_reset_codes_lock_the_code_check(): void
    {
        $user = $this->makeUser();
        $user->forceFill([
            'password_reset_otp' => Hash::make('123456'),
            'password_reset_otp_expires_at' => now()->addMinutes(10),
        ])->save();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->fromIp('10.0.4.1')->postJson('/api/v1/auth/verify-reset-otp', ['email' => $user->email, 'otp' => '654321'])->assertUnprocessable();
        }

        $this->fromIp('10.0.4.2')->postJson('/api/v1/auth/verify-reset-otp', ['email' => $user->email, 'otp' => '123456'])->assertTooManyRequests();
    }

    public function test_auth_routes_have_a_per_ip_limit(): void
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->fromIp('10.0.5.1')->getJson('/api/v1/auth/sites')->assertOk();
        }

        $this->fromIp('10.0.5.1')->getJson('/api/v1/auth/sites')->assertTooManyRequests();
        $this->fromIp('10.0.5.2')->getJson('/api/v1/auth/sites')->assertOk();
    }

    public function test_registration_site_list_has_no_manager_names(): void
    {
        $user = $this->makeUser();
        $site = Site::query()->findOrFail($user->current_site_id);
        $site->forceFill(['site_manager_id' => $user->id])->save();

        $sites = $this->getJson('/api/v1/auth/sites')->assertOk()->json('data');

        $this->assertNotEmpty($sites);
        foreach ($sites as $listed) {
            $this->assertArrayNotHasKey('admin_name', $listed);
        }
    }

    private function makeUser(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create(['name' => 'Throttle company', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Throttle site', 'ar' => 'Throttle site'],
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

    private function login(string $email, string $password, string $ip): TestResponse
    {
        return $this->fromIp($ip)->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password]);
    }

    private function fromIp(string $ip): static
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip]);
    }
}
