<?php

namespace Tests\Feature\Security;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Mail\AccountActivatedMail;
use App\Mail\ForgotPasswordOtpMail;
use App\Mail\ForgotPasswordResetLinkMail;
use App\Mail\TwoFactorOtpMail;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * SEC-17: no passwords in email, and secrets in queued mail are encrypted.
 */
class SecretEmailTest extends TestCase
{
    use RefreshDatabase;

    private const CHOSEN_PASSWORD = 'Password the user chose';

    public function test_activation_email_has_a_set_password_link_and_no_password(): void
    {
        Mail::fake();
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create(['name' => 'Mail company', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Mail site', 'ar' => 'Mail site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $pending = User::factory()->create([
            'current_site_id' => $site->id,
            'password' => self::CHOSEN_PASSWORD,
            'status' => UserStatusEnum::INACTIVE,
        ]);
        $pending->assignRole(UserRoleEnum::CLIENT_USER);
        $super = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $super->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($super);

        $this->postJson('/api/v1/users/bulk-activate', ['user_ids' => [$pending->id]])->assertOk();

        $pending->refresh();
        $this->assertSame(UserStatusEnum::ACTIVE, (int) $pending->status);
        $this->assertTrue(Hash::check(self::CHOSEN_PASSWORD, $pending->password), 'Activation keeps the chosen password.');

        $mail = Mail::queued(AccountActivatedMail::class)->sole();
        $html = $mail->render();
        $this->assertStringNotContainsString('Password:', $html);
        $this->assertStringContainsString('Set a new password', $html);
        parse_str((string) parse_url($mail->setPasswordUrl, PHP_URL_QUERY), $query);
        $this->assertSame($pending->email, $query['email']);

        // The link still works after two days, and only once.
        $this->travel(2)->days();
        Auth::forgetGuards();
        $reset = ['email' => $pending->email, 'reset_token' => $query['token'], 'password' => 'A brand new password', 'password_confirmation' => 'A brand new password'];
        $this->postJson('/api/v1/auth/reset-password', $reset)->assertOk();
        $this->postJson('/api/v1/auth/reset-password', $reset)->assertUnprocessable();
        $this->assertTrue(Hash::check('A brand new password', $pending->fresh()->password));
    }

    public function test_mail_carrying_a_code_or_link_is_encrypted_on_the_queue(): void
    {
        $user = User::factory()->make();
        $mailables = [
            new TwoFactorOtpMail($user, '123456'),
            new ForgotPasswordOtpMail($user, '123456'),
            new ForgotPasswordResetLinkMail($user, 'https://example.test/reset?token=secret'),
            new AccountActivatedMail($user, 'https://example.test/reset?token=secret', 'https://example.test/login'),
        ];

        foreach ($mailables as $mailable) {
            $this->assertInstanceOf(ShouldBeEncrypted::class, $mailable);
            $this->assertTrue((new SendQueuedMailable($mailable))->shouldBeEncrypted, $mailable::class);
        }
    }
}
