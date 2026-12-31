<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRoleEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Nobody deletes their own account: installed apps still show the button (A2, CC-47). */
class DeleteAccountRefusedTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_is_refused_and_keeps_the_account(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create(['name' => 'Company A', 'type' => 1]);
        $site = Site::query()->create(['company_id' => $company->id, 'name' => ['en' => 'Site A', 'ar' => 'Site A'], 'status' => 1]);

        foreach (UserRoleEnum::all() as $role) {
            $user = User::factory()->create(['current_site_id' => $site->id, 'company_id' => $company->id]);
            $user->assignRole($role);
            $user->createToken('phone');
            Sanctum::actingAs($user, ['*']);

            $this->deleteJson('/api/v1/auth/delete-account', [], ['Accept-Language' => 'ar'])
                ->assertForbidden()
                ->assertJsonPath('message', 'تُحذف الحسابات من صفحة المستخدمين فقط. يُرجى الرجوع إلى مسؤول النظام.');

            $this->assertNotSoftDeleted($user);
            $this->assertSame(1, $user->tokens()->count(), "{$role} stays signed in");
        }
    }
}
