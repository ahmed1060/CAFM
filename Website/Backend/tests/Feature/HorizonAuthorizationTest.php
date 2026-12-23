<?php

namespace Tests\Feature;

use App\Enums\UserRoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HorizonAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_a_super_admin_even_in_the_local_environment(): void
    {
        $this->app->instance('env', 'local');

        $this->get(route('horizon.index'))->assertForbidden();

        Role::findOrCreate(UserRoleEnum::ADMIN);
        $admin = User::factory()->create()->assignRole(UserRoleEnum::ADMIN);
        $this->actingAs($admin)->get(route('horizon.index'))->assertForbidden();

        Role::findOrCreate(UserRoleEnum::SUPER_ADMIN);
        $superAdmin = User::factory()->create()->assignRole(UserRoleEnum::SUPER_ADMIN);
        $this->actingAs($superAdmin)->get(route('horizon.index'))->assertOk();
    }
}
