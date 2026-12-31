<?php

namespace Tests\Feature\Users;

use App\Enums\PermissionEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Models\Site;
use App\Models\SystemLog;
use App\Models\User;
use App\Services\UserService;
use App\Support\WorkOrderNotifier;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Step 5.4 (CC-50): permissions for one person on top of their role. */
class ExtraPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private const EXTRA = PermissionEnum::USERS_VIEW_LIST;

    private User $technician;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->app['session']->flush();
        $this->app['auth']->forgetGuards();

        $site = Site::query()->firstOrFail();
        $this->technician = User::factory()->create(['current_site_id' => $site->id]);
        $this->technician->assignRole(UserRoleEnum::TECHNICIAN);
        $this->technician->assignedSites()->sync([$site->id]);
        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);
    }

    public function test_the_super_admin_alone_reads_and_changes_them(): void
    {
        foreach (array_diff(UserRoleEnum::all(), [UserRoleEnum::SUPER_ADMIN]) as $role) {
            $user = User::factory()->create(['current_site_id' => $this->technician->current_site_id]);
            $user->assignRole($role);
            $user->givePermissionTo([PermissionEnum::ROLES_VIEW_PERMISSIONS, PermissionEnum::ROLES_ASSIGN_PERMISSIONS, PermissionEnum::USERS_EDIT]);
            Sanctum::actingAs($user);
            $this->getJson($this->url())->assertForbidden();
            $this->save([self::EXTRA])->assertForbidden();
        }
        $this->assertSame([], $this->technician->fresh()->getDirectPermissions()->all());
    }

    public function test_an_extra_adds_to_the_role_and_works_until_it_is_taken_away(): void
    {
        $ofRole = $this->technician->getPermissionsViaRoles()->pluck('name')->first();
        $this->assertCannotListUsers();

        Sanctum::actingAs($this->superAdmin);
        $this->save([self::EXTRA], '')->assertStatus(422)->assertJsonValidationErrors('reason');
        // What the role already gives is not an extra.
        $this->save([self::EXTRA, $ofRole])->assertOk()->assertJsonPath('data.extra_permissions', [self::EXTRA]);
        $shown = $this->getJson($this->url())->assertOk()->json('data');
        $this->assertSame([self::EXTRA], $shown['extra_permissions']);
        $this->assertSame(UserRoleEnum::TECHNICIAN, $shown['role']);
        $this->assertContains($ofRole, $shown['role_permissions']);
        $this->assertNotContains(self::EXTRA, $shown['role_permissions']);

        // The other technicians got nothing.
        $this->assertFalse(Role::findByName(UserRoleEnum::TECHNICIAN, 'web')->hasPermissionTo(self::EXTRA));
        Sanctum::actingAs($this->technician->fresh());
        $this->getJson('/api/v1/users')->assertOk();
        $this->assertContains(self::EXTRA, $this->getJson('/api/v1/auth/profile')->assertOk()->json('data.permissions'));

        Sanctum::actingAs($this->superAdmin);
        $this->save([], 'Not needed')->assertOk()->assertJsonPath('data.extra_permissions', []);
        $this->assertCannotListUsers();
    }

    public function test_the_log_says_who_got_what_and_why(): void
    {
        Sanctum::actingAs($this->superAdmin);
        $this->save([self::EXTRA], 'Covers for the supervisor')->assertOk();
        $this->save([self::EXTRA], 'Nothing changed')->assertOk();

        $lines = SystemLog::query()->where('action', SystemLogAction::USER_PERMISSIONS_CHANGED)->get();
        $this->assertCount(1, $lines);
        $this->assertSame(0, SystemLog::query()->where('action', SystemLogAction::LINKS_CHANGED)->where('subject_id', $this->technician->id)->where('new_values', 'like', '%permissions%')->count());
        $this->assertSame($this->superAdmin->id, $lines[0]->actor_id);
        $line = $this->getJson('/api/v1/system-logs?record=User&record_id='.$this->technician->id)->assertOk()->json('data.0');
        $this->assertSame('Extra permissions of a user changed', $line['title']);
        $this->assertEqualsCanonicalizing([[self::EXTRA], 'Covers for the supervisor'], array_column($line['changes'], 'to'));
    }

    public function test_they_go_when_the_role_changes_and_stay_when_it_does_not(): void
    {
        Sanctum::actingAs($this->superAdmin);
        $this->save([self::EXTRA])->assertOk();

        // The edit form sends the role with every save.
        app(UserService::class)->updateUser($this->technician->fresh(), ['first_name' => 'Same'], UserRoleEnum::TECHNICIAN);
        $this->assertTrue($this->technician->fresh()->hasDirectPermission(self::EXTRA));

        app(UserService::class)->updateUser($this->technician->fresh(), [], UserRoleEnum::SUPERVISOR);
        $this->assertSame([], $this->technician->fresh()->getDirectPermissions()->all());
        $this->assertSame(['permissions' => [self::EXTRA]], SystemLog::query()->where('action', SystemLogAction::USER_PERMISSIONS_CHANGED)->latest('id')->first()->old_values);
    }

    public function test_what_no_screen_offers_and_who_has_everything_are_refused(): void
    {
        Sanctum::actingAs($this->superAdmin);
        foreach (['view system logs', PermissionEnum::CORRECTIVE_DELETE, 'no.such_permission'] as $name) {
            $this->save([$name])->assertStatus(422)->assertJsonValidationErrors('permission_names.0');
        }
        $this->putJson("/api/v1/users/{$this->superAdmin->id}/permissions", ['permission_names' => [], 'reason' => 'x'])->assertStatus(422);
    }

    public function test_an_extra_that_opens_the_app_counts_for_the_web_and_mobile_boxes(): void
    {
        Role::findByName(UserRoleEnum::TECHNICIAN, 'web')->revokePermissionTo(PermissionEnum::MOBILE_ACCESS);
        Sanctum::actingAs($this->superAdmin);
        $boxes = ['web_access' => false, 'mobile_access' => true];
        $edit = fn () => $this->putJson("/api/v1/users/{$this->technician->id}", $boxes);

        $edit()->assertStatus(422);
        $this->save([PermissionEnum::MOBILE_ACCESS])->assertOk();
        $edit()->assertOk();
        // Now it is their only way in.
        $this->save([])->assertStatus(422)->assertJsonValidationErrors('permission_names');
        $this->assertTrue($this->technician->fresh()->hasDirectPermission(PermissionEnum::MOBILE_ACCESS));
    }

    public function test_a_hold_notice_in_arabic_has_its_fixed_reason_in_arabic(): void
    {
        $reasonIn = new \ReflectionMethod(WorkOrderNotifier::class, 'reasonIn');
        $this->assertSame(['en' => ' (Waiting for a spare part)', 'ar' => ' (في انتظار قطعة غيار)'], $reasonIn->invoke(null, 'Waiting for a spare part'));
        $this->assertSame(['en' => ' (باب مغلق)', 'ar' => ' (باب مغلق)'], $reasonIn->invoke(null, ' باب مغلق '));
        $this->assertSame(['en' => '', 'ar' => ''], $reasonIn->invoke(null, null));
    }

    private function url(): string
    {
        return "/api/v1/users/{$this->technician->id}/permissions";
    }

    /** @param  list<string>  $names */
    private function save(array $names, string $reason = 'Trial')
    {
        return $this->putJson($this->url(), ['permission_names' => $names, 'reason' => $reason]);
    }

    private function assertCannotListUsers(): void
    {
        Sanctum::actingAs($this->technician->fresh());
        $this->getJson('/api/v1/users')->assertForbidden();
    }
}
