<?php

namespace Tests\Feature\Auth;

use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Mail\ForgotPasswordResetLinkMail;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * P1-36 (TEST-02): the plain sign-in, sign-out, forgot-password and change-password paths
 * end to end. Limits, 2FA and token lifetimes have their own tests.
 */
class SignInAndPasswordFlowTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Example password for tests';

    private const NEW_PASSWORD = 'Another example password';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(RolePermissionSeeder::class);
    }

    /** The emailed link opens a page of the web app; without one it is a "page not found". */
    public function test_the_emailed_link_opens_a_page_the_web_app_has(): void
    {
        $routes = file_get_contents(base_path('../Frontend/src/core/routes/index.tsx'));

        $this->assertStringContainsString('path: "'.config('app.frontend_reset_password_path').'"', $routes);
    }

    public function test_a_technician_signs_in_reads_their_profile_and_signs_out(): void
    {
        $user = $this->technician();

        $token = $this->login($user->email, self::PASSWORD)
            ->assertOk()
            ->assertJsonPath('two_factor_required', false)
            ->assertJsonPath('user.id', $user->id)
            ->json('token');

        $this->asToken('GET', '/api/v1/auth/profile', $token)->assertOk();
        $this->asToken('POST', '/api/v1/auth/logout', $token)->assertOk();

        $this->assertNull(PersonalAccessToken::findToken($token));
        $this->asToken('GET', '/api/v1/auth/profile', $token)->assertUnauthorized();
    }

    public function test_a_wrong_password_or_unknown_email_gets_the_same_answer(): void
    {
        $user = $this->technician();

        $wrong = $this->login($user->email, 'not the password')->assertUnprocessable()->assertJsonValidationErrors('email');
        $unknown = $this->login('nobody@example.com', self::PASSWORD)->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertSame($wrong->json('errors.email'), $unknown->json('errors.email'));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_suspended_account_gets_no_token(): void
    {
        $user = $this->technician();
        $user->forceFill(['status' => UserStatusEnum::SUSPENDED])->save();

        $this->login($user->email, self::PASSWORD)->assertForbidden()->assertJsonMissingPath('token');
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_staff_whose_site_is_still_being_onboarded_get_no_token(): void
    {
        $user = $this->technician();
        Site::query()->whereKey($user->current_site_id)->update(['status' => SiteStatusEnum::PENDING_ONBOARDING]);

        $this->login($user->email, self::PASSWORD)->assertForbidden();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_forgot_password_mails_a_link_that_sets_a_new_password_once(): void
    {
        $user = $this->technician();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        // The same answer for an address nobody has, so the form can't be used to find accounts.
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.com'])->assertOk();

        $resetUrl = null;
        Mail::assertQueued(ForgotPasswordResetLinkMail::class, function (ForgotPasswordResetLinkMail $mail) use ($user, &$resetUrl) {
            $resetUrl = $mail->resetUrl;

            return $mail->hasTo($user->email);
        });
        Mail::assertQueuedCount(1);
        parse_str((string) parse_url((string) $resetUrl, PHP_URL_QUERY), $query);
        $this->assertSame($user->email, $query['email']);

        $reset = fn () => $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'reset_token' => $query['token'],
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ]);

        $reset()->assertOk();
        $reset()->assertUnprocessable();

        $this->login($user->email, self::PASSWORD)->assertUnprocessable();
        $this->login($user->email, self::NEW_PASSWORD)->assertOk();
    }

    public function test_a_wrong_or_expired_reset_token_changes_nothing(): void
    {
        $user = $this->technician();
        $user->forceFill([
            'password_reset_token' => Hash::make('example-reset-token'),
            'password_reset_token_expires_at' => now()->addMinutes(15),
        ])->save();
        $body = fn (string $token) => [
            'email' => $user->email,
            'reset_token' => $token,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ];

        $this->postJson('/api/v1/auth/reset-password', $body('another-token'))->assertUnprocessable();

        $this->travel(16)->minutes();
        $this->postJson('/api/v1/auth/reset-password', $body('example-reset-token'))->assertUnprocessable();

        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
    }

    public function test_change_password_needs_the_current_one_and_a_valid_new_one(): void
    {
        $user = $this->technician();
        $token = $this->login($user->email, self::PASSWORD)->json('token');

        $this->asToken('POST', '/api/v1/auth/change-password', $token, [
            'current_password' => 'not the password',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertUnprocessable();
        $this->asToken('POST', '/api/v1/auth/change-password', $token, [
            'current_password' => self::PASSWORD,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertUnprocessable();
        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));

        $this->asToken('POST', '/api/v1/auth/change-password', $token, [
            'current_password' => self::PASSWORD,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertOk()->assertJson(['success' => true]);
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    private function technician(): User
    {
        $site = Site::factory()->create();
        $user = User::factory()->create(['current_site_id' => $site->id, 'password' => self::PASSWORD]);
        $user->assignRole(UserRoleEnum::TECHNICIAN);

        return $user;
    }

    private function login(string $email, string $password): TestResponse
    {
        Auth::forgetGuards();

        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password]);
    }

    private function asToken(string $method, string $path, string $token, array $body = []): TestResponse
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return $this->json($method, $path, $body, ['Authorization' => 'Bearer '.$token]);
    }
}
