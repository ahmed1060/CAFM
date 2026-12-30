<?php

namespace Tests\Feature\Security;

use App\Enums\CompanyTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Mail\ForgotPasswordResetLinkMail;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Services\AuthAttemptLimiter;
use App\Services\TwoFactorAuthentication;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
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
            $this->fromIp('10.0.5.1')->postJson('/api/v1/auth/reset-password', [])->assertUnprocessable();
        }

        $this->fromIp('10.0.5.1')->postJson('/api/v1/auth/reset-password', [])->assertTooManyRequests();
        $this->fromIp('10.0.5.2')->postJson('/api/v1/auth/reset-password', [])->assertUnprocessable();
    }

    /** CC-37 */
    public function test_a_super_admin_lets_a_locked_account_in_at_once(): void
    {
        $user = $this->makeUser();
        for ($attempt = 1; $attempt <= 15; $attempt++) {
            $this->login($user->email, 'wrong password', '10.0.6.'.$attempt)->assertUnprocessable();
        }
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->login($user->email, 'wrong password', '10.0.7.1')->assertUnprocessable();
        }
        $this->login($user->email, self::PASSWORD, '10.0.7.1')->assertTooManyRequests();

        // From the super admin's own address, not the one that was locked.
        $admin = $this->superAdmin();
        $this->unlock($admin, $user)->assertOk();

        $this->login($user->email, self::PASSWORD, '10.0.7.1')->assertOk();
        $this->assertDatabaseHas('system_logs', [
            'action' => 'user_sign_in_unlocked',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'actor_id' => $admin->id,
        ]);
    }

    public function test_the_limits_hold_again_after_an_unlock(): void
    {
        $user = $this->makeUser();
        $lock = function () use ($user) {
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $this->login($user->email, 'wrong password', '10.0.8.1')->assertUnprocessable();
            }
            $this->login($user->email, self::PASSWORD, '10.0.8.1')->assertTooManyRequests();
        };

        $lock();
        $this->unlock($this->superAdmin(), $user)->assertOk();
        $this->travel(2)->minutes(); // the per-IP limit of the auth routes
        $lock();

        // The counters from before the unlock are gone by the time its marker is.
        $this->travel(17)->minutes();
        $this->login($user->email, self::PASSWORD, '10.0.8.1')->assertOk();
    }

    public function test_an_unlock_covers_the_reset_and_the_sign_in_code(): void
    {
        Mail::fake();
        $user = $this->makeUser();
        $limiter = app(AuthAttemptLimiter::class);
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $limiter->sendResetEmail($user->email);
        }
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $limiter->resetCodeFailed($user->email);
            RateLimiter::hit(TwoFactorAuthentication::attemptsKey($user), 900);
        }
        $this->fromIp('10.0.9.1')->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertTooManyRequests();

        $this->unlock($this->superAdmin(), $user)->assertOk();

        $this->fromIp('10.0.9.1')->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        $limiter->ensureResetCodeAllowed($user->email);
        $this->assertSame(0, RateLimiter::attempts(TwoFactorAuthentication::attemptsKey($user)));
    }

    public function test_only_a_super_admin_unlocks_whatever_the_role_was_given(): void
    {
        $user = $this->makeUser();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->login($user->email, 'wrong password', '10.0.10.1')->assertUnprocessable();
        }

        $admin = User::factory()->create(['current_site_id' => $user->current_site_id, 'status' => UserStatusEnum::ACTIVE]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        $admin->givePermissionTo(PermissionEnum::all());

        $this->unlock($admin, $user)->assertForbidden();
        $this->login($user->email, self::PASSWORD, '10.0.10.1')->assertTooManyRequests();
    }

    private function superAdmin(): User
    {
        $admin = User::factory()->create(['status' => UserStatusEnum::ACTIVE]);
        $admin->assignRole(UserRoleEnum::SUPER_ADMIN);

        return $admin;
    }

    private function unlock(User $by, User $user): TestResponse
    {
        Sanctum::actingAs($by, ['*']);
        $response = $this->fromIp('10.9.9.9')->postJson("/api/v1/users/{$user->id}/unlock-sign-in");
        app('auth')->forgetGuards();

        return $response;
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
