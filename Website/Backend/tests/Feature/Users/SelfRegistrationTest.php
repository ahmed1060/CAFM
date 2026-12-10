<?php

namespace Tests\Feature\Users;

use App\Enums\CompanyTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Events\NotificationEvent;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SelfRegistrationTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('registrationRoles')]
    public function test_registration_always_creates_a_pending_client(array $legacyFields): void
    {
        $this->seed(RolePermissionSeeder::class);
        Event::fake([NotificationEvent::class]);

        $user = $this->register($this->createSite('Signup Site'), $legacyFields);

        $this->assertSame([UserRoleEnum::CLIENT_USER], $user->getRoleNames()->all());
        $this->assertSame(UserStatusEnum::INACTIVE, $user->status);
    }

    public static function registrationRoles(): array
    {
        return [
            'role omitted' => [[]],
            'legacy technician selection' => [['role' => UserRoleEnum::TECHNICIAN]],
            'privileged role ignored' => [['role' => UserRoleEnum::SUPER_ADMIN]],
        ];
    }

    public function test_pending_registration_notifies_active_approvers_with_site_access(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->createSite('Signup Site');
        $otherSite = $this->createSite('Other Site');

        $superAdmin = User::factory()->create(['status' => UserStatusEnum::ACTIVE]);
        $superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);

        $role = Role::findOrCreate('test-approver', 'web');
        $role->givePermissionTo(PermissionEnum::USERS_ACTIVATE);
        $siteApprover = $this->createActiveUserAtSite($otherSite);
        $siteApprover->assignedSites()->attach($site->id);
        $siteApprover->assignRole($role);

        $directApprover = $this->createActiveUserAtSite($site);
        $directApprover->givePermissionTo(PermissionEnum::USERS_ACTIVATE);

        $unprivileged = $this->createActiveUserAtSite($site);
        $unprivileged->assignRole(UserRoleEnum::SUPERVISOR);

        $otherSiteApprover = $this->createActiveUserAtSite($otherSite);
        $otherSiteApprover->assignRole($role);

        $inactiveApprover = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::INACTIVE,
        ]);
        $inactiveApprover->assignRole($role);

        Event::fake([NotificationEvent::class]);
        $user = $this->register($site);

        $notifications = Event::dispatched(NotificationEvent::class)
            ->map(fn (array $arguments) => $arguments[0]);

        $this->assertEqualsCanonicalizing(
            [$user->id, $superAdmin->id, $siteApprover->id, $directApprover->id],
            $notifications->map(fn (NotificationEvent $event) => $event->receiver->id)->all(),
        );

        foreach ($notifications as $notification) {
            $this->assertTrue($notification->sendEmail);
            $this->assertTrue($notification->reference->is($user));
        }
    }

    private function register(Site $site, array $legacyFields = []): User
    {
        $email = 'signup@example.test';

        $this->postJson('/api/v1/auth/register', [
            'site_id' => $site->id,
            'first_name' => 'Test',
            'last_name' => 'Registrant',
            'email' => $email,
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
            ...$legacyFields,
        ])->assertCreated();

        return User::query()->where('email', $email)->sole();
    }

    private function createSite(string $name): Site
    {
        $company = Company::query()->create([
            'name' => $name.' Company',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function createActiveUserAtSite(Site $site): User
    {
        return User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
    }
}
