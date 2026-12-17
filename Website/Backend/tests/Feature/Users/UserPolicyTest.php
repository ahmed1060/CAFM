<?php

namespace Tests\Feature\Users;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserStatusEnum;
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->site = $this->site();
        $this->admin = $this->member('admin', $this->site);
        $this->admin->givePermissionTo(['users.edit', 'users.create', 'users.assign_to_site', 'users.activate']);
        Sanctum::actingAs($this->admin);
    }

    public function test_admin_cannot_promote_self_or_create_privileged_accounts(): void
    {
        $this->admin->givePermissionTo('users.change_role');
        $this->putJson('/api/v1/users/'.$this->admin->id, ['role' => 'super_admin'])->assertForbidden();
        $this->postJson('/api/v1/users', [
            'first_name' => 'Test', 'last_name' => 'Account', 'email' => 'new@example.test',
            'password' => 'test-password', 'role' => 'admin', 'company_id' => $this->site->company_id,
            'department_ids' => [$this->department($this->site->company_id)->id],
        ])->assertForbidden();
    }

    public function test_user_and_site_writes_require_full_membership_scope(): void
    {
        $other = $this->site();
        $foreign = $this->member('technician', $other);
        $this->putJson('/api/v1/users/'.$foreign->id, ['first_name' => 'Changed'])->assertForbidden();
        $local = $this->member('technician', $this->site);
        $url = '/api/v1/users/'.$local->id;
        $this->putJson($url, ['current_site_id' => $other->id])->assertForbidden();
        $this->postJson($url.'/assign-sites', ['site_ids' => [$other->id]])->assertForbidden();
        $this->putJson($url, ['site_ids' => [$this->site($this->site->company_id)->id]])->assertForbidden();
        $this->putJson($url, ['first_name' => 'Changed'])->assertOk();
        $local->assignedSites()->attach($other);
        $this->putJson($url, ['first_name' => 'Blocked'])->assertForbidden();
    }

    public function test_edits_cannot_take_over_accounts_or_bypass_role_permission(): void
    {
        $target = $this->member('technician', $this->site);
        $url = '/api/v1/users/'.$target->id;
        $this->putJson($url, ['email' => 'changed@example.test'])->assertForbidden();
        $this->putJson($url, ['password' => 'test-password'])->assertForbidden();
        $this->postJson('/api/v1/users/bulk-activate', ['user_ids' => [$target->id]])->assertForbidden();
        $this->putJson($url, ['role' => 'supervisor'])->assertForbidden();
        $this->admin->givePermissionTo('users.change_role');
        $this->putJson($url, ['role' => 'supervisor'])->assertOk();
    }

    public function test_other_management_routes_reject_foreign_targets_and_allow_super_admin_edits(): void
    {
        $this->admin->givePermissionTo(['users.view_details', 'users.delete']);
        $foreign = $this->member('technician', $this->site());
        $url = '/api/v1/users/'.$foreign->id;
        $this->getJson($url)->assertForbidden();
        $this->patchJson($url.'/status', ['status' => UserStatusEnum::ACTIVE])->assertForbidden();
        $this->deleteJson($url.'/sites/'.$foreign->current_site_id)->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        Sanctum::actingAs($this->member('super_admin', $this->site));
        $this->putJson($url, ['email' => 'updated@example.test'])->assertOk();
        $this->assertSame('updated@example.test', $foreign->refresh()->email);
    }

    public function test_department_assignment_requires_edit_permission_and_manageable_target(): void
    {
        $supervisor = $this->member('supervisor', $this->site);
        $local = $this->member('technician', $this->site);
        $foreign = $this->member('technician', $this->site());
        $department = Department::create(['name' => ['en' => 'Test'], 'active' => true, 'company_id' => $this->site->company_id]);
        $payload = ['department_ids' => [$department->id]];
        Sanctum::actingAs($supervisor);
        $this->postJson("/api/v1/users/{$supervisor->id}/assign-departments", $payload)->assertForbidden();
        $this->postJson("/api/v1/users/{$local->id}/assign-departments", $payload)->assertForbidden();
        Sanctum::actingAs($this->admin);
        // P1-30: a valid department of the foreign user's own company, so only the policy can refuse.
        $foreignPayload = ['department_ids' => [$this->department((int) Site::query()->whereKey($foreign->current_site_id)->value('company_id'))->id]];
        $this->postJson("/api/v1/users/{$foreign->id}/assign-departments", $foreignPayload)->assertForbidden();
        $this->postJson("/api/v1/users/{$local->id}/assign-departments", $payload)->assertOk();
    }

    private function member(string $role, Site $site): User
    {
        $user = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $user->assignRole($role);
        // P1-29 (INT-08): staff always have a department.
        $user->assignedDepartments()->sync([$this->department($site->company_id)->id]);

        return $user;
    }

    private function department(int $companyId): Department
    {
        // P1-30: departments belong to a company.
        return Department::query()->firstOrCreate(
            ['name->en' => 'Maintenance', 'company_id' => $companyId],
            ['name' => ['en' => 'Maintenance'], 'active' => true, 'company_id' => $companyId],
        );
    }

    private function site(?int $companyId = null): Site
    {
        return Site::create([
            'company_id' => $companyId ?? Company::create([
                'name' => fake()->unique()->company(), 'type' => CompanyTypeEnum::CORPORATION,
            ])->id,
            'name' => ['en' => 'Test site', 'ar' => 'Test site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }
}
