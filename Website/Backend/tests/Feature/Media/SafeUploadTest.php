<?php

namespace Tests\Feature\Media;

use App\Models\User;
use App\Services\MediaService;
use App\Support\Uploads\UploadKind;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SafeUploadTest extends TestCase
{
    use RefreshDatabase;

    private const GENERATED_PATH = '#^[A-Za-z0-9]{40}/[A-Za-z0-9]{40}\.%s$#';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('tmp');
        Storage::fake('public');
    }

    public function test_a_php_file_is_refused(): void
    {
        $this->signIn();

        $this->postJson('/api/v1/media/upload', [
            'file' => UploadedFile::fake()->createWithContent('x.php', '<?php echo phpinfo();'),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');

        $this->assertSame([], Storage::disk('tmp')->allFiles());
    }

    public function test_a_php_file_renamed_as_an_image_is_refused(): void
    {
        $this->signIn();

        $this->postJson('/api/v1/media/upload', [
            'file' => UploadedFile::fake()->createWithContent('x.jpg', '<?php system($_GET["c"]);'),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');

        $this->assertSame([], Storage::disk('tmp')->allFiles());
    }

    public function test_html_and_svg_files_are_refused_in_a_multiple_upload(): void
    {
        $this->signIn();

        $this->postJson('/api/v1/media/upload-multiple', [
            'files' => [
                UploadedFile::fake()->image('photo.jpg'),
                UploadedFile::fake()->createWithContent('page.html', '<html><script>alert(1)</script></html>'),
                UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'),
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors(['files.1', 'files.2']);

        $this->assertSame([], Storage::disk('tmp')->allFiles());
    }

    public function test_an_allowed_image_is_stored_under_a_generated_name(): void
    {
        $this->signIn();

        $path = $this->postJson('/api/v1/media/upload', [
            'file' => UploadedFile::fake()->image('holiday photo.jpg', 20, 20),
        ])->assertOk()->json('path');

        $this->assertMatchesRegularExpression(sprintf(self::GENERATED_PATH, 'jpg'), $path);
        Storage::disk('tmp')->assertExists($path);
    }

    public function test_pdf_and_heic_files_get_the_extension_of_their_content(): void
    {
        $this->signIn();

        $paths = $this->postJson('/api/v1/media/upload-multiple', [
            'files' => [
                UploadedFile::fake()->createWithContent('report.php', $this->pdfBytes()),
                UploadedFile::fake()->createWithContent('IMG_0001.HEIC', $this->heicBytes()),
                UploadedFile::fake()->image('screen.png', 20, 20),
            ],
        ])->assertOk()->json('paths');

        $this->assertCount(3, $paths);
        $this->assertMatchesRegularExpression(sprintf(self::GENERATED_PATH, 'pdf'), $paths[0]);
        $this->assertMatchesRegularExpression(sprintf(self::GENERATED_PATH, 'heic'), $paths[1]);
        $this->assertMatchesRegularExpression(sprintf(self::GENERATED_PATH, 'png'), $paths[2]);
    }

    public function test_moving_a_temporary_php_file_into_public_storage_is_refused(): void
    {
        // A file left on the tmp disk by an upload made before the type check existed.
        Storage::disk('tmp')->put('legacy/x.php', '<?php echo 1;');

        try {
            MediaService::move('tmp', 'public', 'legacy/x.php', 'assets/1', UploadKind::MEDIA);
            $this->fail('The PHP file was moved into public storage.');
        } catch (ValidationException) {
            $this->assertSame([], Storage::disk('public')->allFiles());
            Storage::disk('tmp')->assertExists('legacy/x.php');
        }
    }

    public function test_moving_an_image_gives_it_a_generated_name(): void
    {
        Storage::disk('tmp')->put('legacy/photo.png.php', $this->pngBytes());

        $moved = MediaService::move('tmp', 'public', 'legacy/photo.png.php', 'work-orders/7', UploadKind::IMAGE);

        $this->assertMatchesRegularExpression('#^work-orders/7/[A-Za-z0-9]{40}\.png$#', $moved);
        Storage::disk('public')->assertExists($moved);
        Storage::disk('tmp')->assertMissing('legacy/photo.png.php');
    }

    public function test_a_pdf_cannot_be_attached_where_only_photos_are_allowed(): void
    {
        Storage::disk('tmp')->put('legacy/report.pdf', $this->pdfBytes());

        $this->expectException(ValidationException::class);

        MediaService::move('tmp', 'public', 'legacy/report.pdf', 'incidents/3', UploadKind::IMAGE);
    }

    private function signIn(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    private function pngBytes(): string
    {
        // Keep the fake file in a variable: its temp file is deleted once the object goes away.
        $image = UploadedFile::fake()->image('p.png', 4, 4);

        return (string) file_get_contents($image->getRealPath());
    }

    private function pdfBytes(): string
    {
        return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
    }

    private function heicBytes(): string
    {
        // ISO base media header with the HEIC brand, as written by iPhone cameras.
        return "\x00\x00\x00\x18ftypheic\x00\x00\x00\x00mif1heic".str_repeat("\x00", 64);
    }
}
