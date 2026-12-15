<?php

namespace Tests\Feature\Security;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Exports\PpmPlanDataExport;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Support\PublicErrorMessage;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

/**
 * SEC-18: raw exception text never reaches the client.
 */
class PublicErrorMessageTest extends TestCase
{
    use RefreshDatabase;

    private const INTERNAL = "SQLSTATE[42S02]: Base table or view not found: 1146 Table 'tameer.secret_table' doesn't exist";

    public function test_failed_export_returns_a_reference_not_the_exception(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create(['name' => 'Export company', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Export site', 'ar' => 'Export site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $super = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $super->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($super);

        $this->mock(PpmPlanDataExport::class)
            ->shouldReceive('buildFromQuery')
            ->andThrow(new RuntimeException(self::INTERNAL));
        Log::spy();

        $message = $this->getJson('/api/v1/ppm-plans/export')->assertStatus(500)->json('message');

        $this->assertStringNotContainsString('SQLSTATE', $message);
        $this->assertStringNotContainsString('secret_table', $message);
        $this->assertMatchesRegularExpression('/^Export failed\. Reference: [A-Z0-9]{8}$/', $message);
        $reference = substr($message, -8);
        Log::shouldHaveReceived('error')->withArgs(
            fn (string $logged, array $context) => $context['reference'] === $reference
                && $context['exception']->getMessage() === self::INTERNAL
        )->once();
    }

    public function test_messages_written_for_users_pass_through(): void
    {
        $validation = ValidationException::withMessages(['file' => ['The file must be a spreadsheet.']]);

        $this->assertSame($validation->getMessage(), PublicErrorMessage::for($validation, 'Import failed.'));
        $this->assertSame(
            'The import must specify your company.',
            PublicErrorMessage::for(new AuthorizationException('The import must specify your company.'), 'Import failed.')
        );
        $this->assertStringStartsWith('Import failed. Reference: ', PublicErrorMessage::for(new RuntimeException(self::INTERNAL), 'Import failed.'));
    }
}
