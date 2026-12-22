<?php

namespace Tests\Feature\TrackB;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * P1-24 (BE-06, API-07): the API answers in the language the client asks for, matching
 * region tags and lists the way browsers send them, English when it can't tell, and Arabic
 * validation messages are real sentences, not keys.
 */
class ApiLanguageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('locale')->group(function () {
            Route::get('/_trackb/lang-probe', fn () => ['locale' => App::getLocale()]);
            Route::post('/_trackb/lang-probe', function (Request $request) {
                $request->validate(['email' => ['required', 'email']]);

                return ['ok' => true];
            });
        });
    }

    private function localeFor(?string $header): string
    {
        $headers = $header === null ? [] : ['Accept-Language' => $header];

        return $this->getJson('/_trackb/lang-probe', $headers)->assertOk()->json('locale');
    }

    public function test_the_requested_language_is_used_with_region_tags_and_quality_lists(): void
    {
        $this->assertSame('ar', $this->localeFor('ar'));
        $this->assertSame('ar', $this->localeFor('ar-EG'));
        $this->assertSame('ar', $this->localeFor('ar-SA,ar;q=0.9,en;q=0.8'));
        $this->assertSame('en', $this->localeFor('en'));
        $this->assertSame('en', $this->localeFor('en-US'));
        $this->assertSame('en', $this->localeFor('en-US,en;q=0.9'));
        $this->assertSame('en', $this->localeFor('fr-FR,en;q=0.5,ar;q=0.4'));
    }

    public function test_a_missing_or_unknown_language_gets_english(): void
    {
        $this->assertSame('en', $this->localeFor(null));
        $this->assertSame('en', $this->localeFor('fr'));
        $this->assertSame('en', $this->localeFor('de-DE,fr;q=0.8'));
        $this->assertSame('en', config('app.fallback_locale'));
    }

    public function test_an_arabic_request_gets_arabic_validation_messages(): void
    {
        $response = $this->postJson('/_trackb/lang-probe', ['email' => 'not-an-email'], ['Accept-Language' => 'ar'])
            ->assertStatus(422);

        $this->assertSame('يجب أن يكون حقل البريد الإلكتروني بريدًا إلكترونيًا صحيحًا.', $response->json('errors.email.0'));
        $this->assertStringNotContainsString('validation.', $response->json('message'));
    }

    public function test_an_english_request_gets_english_validation_messages(): void
    {
        $this->postJson('/_trackb/lang-probe', [], ['Accept-Language' => 'en-US,en;q=0.9'])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'The email field is required.');
    }

    public function test_the_arabic_validation_file_has_every_english_message(): void
    {
        // Attribute names are optional per language (English has none).
        $english = Arr::dot(Arr::except(require lang_path('en/validation.php'), 'attributes'));
        $arabic = Arr::dot(Arr::except(require lang_path('ar/validation.php'), 'attributes'));

        $missing = array_diff(array_keys($english), array_keys($arabic));

        $this->assertSame([], array_values($missing));
    }

    public function test_the_auth_messages_the_app_uses_exist_in_both_languages(): void
    {
        foreach (['en', 'ar'] as $locale) {
            foreach (['auth.unauthorized', 'auth.unauthenticated'] as $key) {
                $this->assertNotSame($key, __($key, [], $locale), "$key is missing in $locale");
            }
        }
    }
}
