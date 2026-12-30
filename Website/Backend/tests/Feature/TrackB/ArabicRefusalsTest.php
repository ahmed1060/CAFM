<?php

namespace Tests\Feature\TrackB;

use App\Support\ErrorTranslations;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * An Arabic user reads the reason for a refusal in Arabic, however the server refuses.
 */
class ArabicRefusalsTest extends TestCase
{
    private const NOT_YOURS = 'أمر العمل هذا غير معيَّن لك.';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('locale')->group(function () {
            Route::get('/_trackb/refuse/abort', fn () => abort(403, 'You are not assigned to this work order.'));
            Route::get('/_trackb/refuse/reply', fn () => response()->json(['message' => 'You are not assigned to this work order.'], 422));
            Route::get('/_trackb/refuse/validation', fn () => throw ValidationException::withMessages([
                'message' => 'You are not assigned to this work order.',
                'quantity' => ['The quantity that came back must be between 0 and 2.5.'],
            ]));
            Route::get('/_trackb/refuse/unknown', fn () => abort(409, 'Something nobody translated.'));
            Route::get('/_trackb/fine', fn () => ['message' => 'Asset not found']);
        });
    }

    public function test_every_way_of_refusing_answers_in_arabic(): void
    {
        $arabic = ['Accept-Language' => 'ar'];

        $this->getJson('/_trackb/refuse/abort', $arabic)->assertForbidden()->assertJsonPath('message', self::NOT_YOURS);
        $this->getJson('/_trackb/refuse/reply', $arabic)->assertUnprocessable()->assertJsonPath('message', self::NOT_YOURS);
        $this->getJson('/_trackb/refuse/validation', $arabic)->assertUnprocessable()
            ->assertJsonPath('message', self::NOT_YOURS.' (+1)')
            ->assertJsonPath('errors.message.0', self::NOT_YOURS)
            ->assertJsonPath('errors.quantity.0', 'يجب أن تكون الكمية الراجعة بين 0 و 2.5.');
    }

    public function test_english_a_good_answer_and_an_unknown_reason_stay_as_they_are(): void
    {
        $this->getJson('/_trackb/refuse/abort', ['Accept-Language' => 'en'])->assertJsonPath('message', 'You are not assigned to this work order.');
        $this->getJson('/_trackb/refuse/unknown', ['Accept-Language' => 'ar'])->assertStatus(409)->assertJsonPath('message', 'Something nobody translated.');
        $this->getJson('/_trackb/fine', ['Accept-Language' => 'ar'])->assertOk()->assertJsonPath('message', 'Asset not found');
    }

    public function test_a_message_with_values_keeps_them(): void
    {
        $this->assertSame(
            'الرصيد لا يكفي: الموجود 1.5 والمطلوب 3. سجّل استلام كمية أخرى، أو اجرد الرف إذا كان الرقم غير صحيح.',
            ErrorTranslations::message('Not enough in stock: 1.5 on hand, 3 needed. Receive more, or count the shelf if the number is wrong.', 'ar'),
        );
    }

    public function test_every_refusal_written_in_the_code_has_its_arabic(): void
    {
        $lines = json_decode((string) file_get_contents(lang_path('ar.json')), true);
        $missing = [];

        foreach (Finder::create()->files()->in(app_path())->name('*.php')->notPath(['Imports', 'Console', 'Jobs']) as $file) {
            preg_match_all(
                "/(?:throwValidationException\(|abort\(\s*4\d\d,|showMessage\((?=\s*'(?:[^'\\\\]|\\\\.)*'\s*,\s*4\d\d))\s*'((?:[^'\\\\]|\\\\.)*)'/",
                $file->getContents(),
                $found,
            );
            foreach ($found[1] as $message) {
                $message = stripslashes($message);
                if (! isset($lines[$message])) {
                    $missing[] = $file->getRelativePathname().': '.$message;
                }
            }
        }

        $this->assertSame([], $missing, 'Add the Arabic of these to lang/ar.json');
    }
}
