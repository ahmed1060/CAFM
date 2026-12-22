<?php

namespace Tests\Feature\Security;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SEC-15 (owner decision 15 Dec 2026): no self-registration and no public site list.
 * Accounts are created by admins.
 */
class SelfRegistrationClosedTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_signup_and_site_list_are_gone(): void
    {
        $company = Company::query()->create(['name' => 'Closed signup', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Closed site', 'ar' => 'Closed site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $this->getJson('/api/v1/auth/sites')->assertNotFound();
        $this->postJson('/api/v1/auth/register', [
            'site_id' => $site->id,
            'first_name' => 'Test',
            'last_name' => 'Registrant',
            'email' => 'signup@example.test',
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
        ])->assertNotFound();

        $this->assertFalse(User::query()->where('email', 'signup@example.test')->exists());
    }
}
