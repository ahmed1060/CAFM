<?php

namespace Tests\Feature\Users;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Models\Site;
use App\Models\User;
use App\Support\MobileClient;
use App\Support\PlatformAccess;
use App\Support\RolePermissions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Owner decision (Dec 28, IC-23): two boxes on the user, Web and Mobile, say where they may work.
 */
class PlatformAccessTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Example password for tests';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(RolePermissionSeeder::class);
    }

    /** @return array<string, array{bool, bool}> */
    public static function boxes(): array
    {
        return ['both' => [true, true], 'web only' => [true, false], 'mobile only' => [false, true]];
    }

    #[DataProvider('boxes')]
    public function test_a_user_signs_in_only_where_the_boxes_are_open(bool $web, bool $mobile): void
    {
        $user = $this->user(UserRoleEnum::TECHNICIAN, ['web_access' => $web, 'mobile_access' => $mobile]);

        foreach (['web' => [$web, PlatformAccess::WEB_DENIED_CODE], 'mobile' => [$mobile, MobileClient::DENIED_CODE]] as $client => [$open, $code]) {
            $reply = $this->login($user->email, $client);
            $open
                ? $reply->assertOk()->assertJsonStructure(['token'])
                : $reply->assertForbidden()->assertJsonPath('code', $code)->assertJsonMissingPath('token');
        }
    }

    public function test_closing_a_box_ends_the_session_that_is_open_there_only(): void
    {
        $user = $this->user(UserRoleEnum::SUPERVISOR);
        $token = $this->login($user->email, 'web')->json('token');
        $this->profile($token, 'web')->assertOk();

        $user->update(['web_access' => false]);

        $this->profile($token, 'web')->assertForbidden()
            ->assertJsonPath('code', PlatformAccess::WEB_DENIED_CODE)
            ->assertJsonPath('message', PlatformAccess::WEB_DENIED);
        $this->profile($token, 'mobile')->assertOk();
    }

    public function test_the_reason_comes_in_arabic(): void
    {
        $user = $this->user(UserRoleEnum::TECHNICIAN, ['web_access' => false]);

        $this->login($user->email, 'web', ['Accept-Language' => 'ar'])->assertForbidden()
            ->assertJsonPath('message', 'حسابك غير مفتوح على الموقع. استخدم تطبيق الموبايل أو تواصل مع مسؤول النظام.');
    }

    public function test_the_mobile_box_does_not_open_the_app_for_a_role_without_it(): void
    {
        $user = $this->user(UserRoleEnum::TECHNICIAN);
        RolePermissions::revoke(UserRoleEnum::TECHNICIAN, [PermissionEnum::MOBILE_ACCESS]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->login($user->email, 'mobile')->assertForbidden()->assertJsonPath('message', MobileClient::DENIED_MESSAGE);
    }

    public function test_a_super_admin_and_an_older_app_build_are_not_stopped(): void
    {
        $super = $this->user(UserRoleEnum::SUPER_ADMIN, ['web_access' => false, 'mobile_access' => false]);
        $this->login($super->email, 'web')->assertOk();
        $this->login($super->email, 'mobile')->assertOk();

        // App builds from before the header send none: they keep working for a mobile only user.
        $technician = $this->user(UserRoleEnum::TECHNICIAN, ['web_access' => false]);
        $this->login($technician->email, null)->assertOk();
    }

    public function test_the_boxes_are_saved_when_a_user_is_made_and_changed(): void
    {
        $site = Site::factory()->create();
        Sanctum::actingAs($this->user(UserRoleEnum::SUPER_ADMIN), ['*']);

        $id = $this->postJson('/api/v1/users', $this->payload($site) + ['web_access' => false])->assertCreated()
            ->assertJsonPath('data.web_access', false)
            ->assertJsonPath('data.mobile_access', true)
            ->json('data.id');
        $this->putJson("/api/v1/users/{$id}", ['web_access' => true, 'mobile_access' => false])->assertOk()
            ->assertJsonPath('data.web_access', true)
            ->assertJsonPath('data.mobile_access', false);
        // A change that says nothing about the boxes leaves them.
        $this->putJson("/api/v1/users/{$id}", ['first_name' => 'Other'])->assertOk()->assertJsonPath('data.mobile_access', false);

    }

    public function test_a_new_technician_or_client_starts_on_the_app_only(): void
    {
        $site = Site::factory()->create();
        Sanctum::actingAs($this->user(UserRoleEnum::SUPER_ADMIN), ['*']);

        $this->postJson('/api/v1/users', $this->payload($site))->assertCreated()
            ->assertJsonPath('data.web_access', false)->assertJsonPath('data.mobile_access', true);
        $this->postJson('/api/v1/users', ['role' => UserRoleEnum::SITE_MANAGER] + $this->payload($site))->assertCreated()
            ->assertJsonPath('data.web_access', true)->assertJsonPath('data.mobile_access', true);
        // What was chosen on the form wins.
        $this->postJson('/api/v1/users', $this->payload($site) + ['web_access' => true, 'mobile_access' => true])->assertCreated()
            ->assertJsonPath('data.web_access', true);

        // A role whose app was closed starts on the web, or nobody could be added to it.
        RolePermissions::revoke(UserRoleEnum::CLIENT_USER, [PermissionEnum::MOBILE_ACCESS]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->postJson('/api/v1/users', $this->payload($site))->assertCreated()->assertJsonPath('data.web_access', true);
    }

    public function test_a_user_is_never_left_with_nowhere_to_work(): void
    {
        $site = Site::factory()->create();
        Sanctum::actingAs($this->user(UserRoleEnum::SUPER_ADMIN), ['*']);

        $this->postJson('/api/v1/users', $this->payload($site) + ['web_access' => false, 'mobile_access' => false])
            ->assertUnprocessable()->assertJsonPath('errors.web_access.0', PlatformAccess::CHOOSE_ONE);

        // The boxes that are not sent count as they are saved.
        $user = $this->user(UserRoleEnum::CLIENT_USER, ['web_access' => false]);
        $this->putJson("/api/v1/users/{$user->id}", ['mobile_access' => false])
            ->assertUnprocessable()->assertJsonPath('errors.web_access.0', PlatformAccess::CHOOSE_ONE);

        // A role without the mobile app: mobile only would lock its users out.
        RolePermissions::revoke(UserRoleEnum::SUPERVISOR, [PermissionEnum::MOBILE_ACCESS]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $supervisor = $this->user(UserRoleEnum::SUPERVISOR);
        $this->putJson("/api/v1/users/{$supervisor->id}", ['web_access' => false])
            ->assertUnprocessable()->assertJsonPath('errors.web_access.0', PlatformAccess::ROLE_NEEDS_WEB);
        $this->putJson("/api/v1/users/{$user->id}", ['role' => UserRoleEnum::SUPERVISOR])
            ->assertUnprocessable()->assertJsonPath('errors.web_access.0', PlatformAccess::ROLE_NEEDS_WEB);
    }

    /** @return array<string, mixed> */
    private function payload(Site $site): array
    {
        return [
            'first_name' => 'New',
            'last_name' => 'Client',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'Example-Password-2026!',
            'role' => UserRoleEnum::CLIENT_USER,
            'site_ids' => [$site->id],
        ];
    }

    /** @param array<string, mixed> $attributes */
    private function user(string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes + ['current_site_id' => Site::factory()->create()->id, 'password' => self::PASSWORD]);
        $user->assignRole($role);

        return $user->fresh();
    }

    /** @param array<string, string> $headers */
    private function login(string $email, ?string $client, array $headers = []): TestResponse
    {
        Auth::forgetGuards();

        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => self::PASSWORD], $headers + $this->client($client));
    }

    private function profile(string $token, string $client): TestResponse
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->getJson('/api/v1/auth/profile', ['Authorization' => 'Bearer '.$token] + $this->client($client));
    }

    /** @return array<string, string> */
    private function client(?string $client): array
    {
        return $client === null ? [] : [MobileClient::HEADER => $client];
    }
}
