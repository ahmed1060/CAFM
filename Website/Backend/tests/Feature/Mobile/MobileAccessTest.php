<?php

namespace Tests\Feature\Mobile;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Models\Site;
use App\Models\User;
use App\Support\MobileClient;
use App\Support\RolePermissions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Owner decision (Dec 22): `mobile.access` is a per-role switch on the Roles screen. Every role
 * has it by default; a role without it can't sign in to the mobile app or use the API from it.
 * The web app (no X-Client header) is not affected. Also covers the site dashboard API now
 * needing dashboard.home.view, like the web page.
 */
class MobileAccessTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Example password for tests';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_every_seeded_role_but_the_store_keeper_has_mobile_access_by_default(): void
    {
        foreach (UserRoleEnum::all() as $role) {
            $user = $this->userWithRole($role);
            // The store keeper works on the web (warehouse, Q1 of Dec 25).
            $this->assertSame($role !== UserRoleEnum::STORE_KEEPER, $user->can(PermissionEnum::MOBILE_ACCESS), $role);
        }
    }

    public function test_a_role_with_mobile_access_signs_in_from_the_app(): void
    {
        $user = $this->userWithRole(UserRoleEnum::TECHNICIAN);

        $this->login($user->email, mobile: true)
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['token']);
    }

    public function test_a_role_without_mobile_access_gets_no_token_from_the_app(): void
    {
        $user = $this->userWithRole(UserRoleEnum::TECHNICIAN);
        $this->revoke(UserRoleEnum::TECHNICIAN);

        $this->login($user->email, mobile: true)
            ->assertForbidden()
            ->assertJsonPath('code', MobileClient::DENIED_CODE)
            ->assertJsonMissingPath('token');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_the_web_sign_in_is_not_affected_by_the_switch(): void
    {
        $user = $this->userWithRole(UserRoleEnum::TECHNICIAN);
        $this->revoke(UserRoleEnum::TECHNICIAN);

        $this->login($user->email, mobile: false)->assertOk()->assertJsonStructure(['token']);
    }

    public function test_turning_the_switch_off_blocks_an_app_session_already_open(): void
    {
        $user = $this->userWithRole(UserRoleEnum::TECHNICIAN);
        $token = $this->login($user->email, mobile: true)->assertOk()->json('token');

        $this->send('GET', '/api/v1/auth/profile', $token, mobile: true)->assertOk();

        $this->revoke(UserRoleEnum::TECHNICIAN);

        $this->send('GET', '/api/v1/auth/profile', $token, mobile: true)
            ->assertForbidden()
            ->assertJsonPath('code', MobileClient::DENIED_CODE);
        // The same token from the web still works.
        $this->send('GET', '/api/v1/auth/profile', $token, mobile: false)->assertOk();
        // Signing out still works from the app.
        $this->send('POST', '/api/v1/auth/logout', $token, mobile: true)->assertOk();
    }

    public function test_super_admin_always_passes(): void
    {
        $user = $this->userWithRole(UserRoleEnum::SUPER_ADMIN);
        $this->revoke(UserRoleEnum::SUPER_ADMIN);

        $this->login($user->email, mobile: true)->assertOk()->assertJsonStructure(['token']);
    }

    public function test_the_site_dashboard_api_needs_its_permission(): void
    {
        $technician = $this->userWithRole(UserRoleEnum::TECHNICIAN);
        $manager = $this->userWithRole(UserRoleEnum::SITE_MANAGER);

        $this->assertFalse($technician->can(PermissionEnum::DASHBOARD_HOME_VIEW));
        $this->assertTrue($manager->can(PermissionEnum::DASHBOARD_HOME_VIEW));

        $technicianToken = $this->login($technician->email, mobile: true)->json('token');
        $managerToken = $this->login($manager->email, mobile: true)->json('token');

        $this->send('GET', '/api/v1/reports/dashboard', $technicianToken, mobile: true)->assertForbidden();
        $this->send('GET', '/api/v1/reports/dashboard', $managerToken, mobile: true)->assertOk();
    }

    private function userWithRole(string $role): User
    {
        $site = Site::factory()->create();
        $user = User::factory()->create(['current_site_id' => $site->id, 'password' => self::PASSWORD]);
        $user->assignRole($role);

        return $user->fresh();
    }

    private function revoke(string $role): void
    {
        RolePermissions::revoke($role, [PermissionEnum::MOBILE_ACCESS]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function login(string $email, bool $mobile): TestResponse
    {
        Auth::forgetGuards();

        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => self::PASSWORD], $this->headers($mobile));
    }

    private function send(string $method, string $path, string $token, bool $mobile): TestResponse
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->json($method, $path, [], ['Authorization' => 'Bearer '.$token] + $this->headers($mobile));
    }

    /** @return array<string, string> */
    private function headers(bool $mobile): array
    {
        return $mobile ? [MobileClient::HEADER => MobileClient::VALUE] : [];
    }
}
