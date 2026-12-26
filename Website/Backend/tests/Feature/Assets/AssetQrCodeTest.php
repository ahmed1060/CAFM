<?php

namespace Tests\Feature\Assets;

use App\Models\Asset;
use App\Services\AssetService;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssetQrCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_stored_picture_is_the_qr_code_of_the_asset_id(): void
    {
        Storage::fake('public');
        $asset = Asset::factory()->create();

        app(AssetService::class)->generateAndSaveQrCode($asset);

        $path = 'assets/qr/'.basename((string) $asset->refresh()->qr_code_url);
        Storage::disk('public')->assertExists($path);
        $image = imagecreatefromstring((string) Storage::disk('public')->get($path));
        $this->assertNotFalse($image);
        $this->assertSame([256, 256], [imagesx($image), imagesy($image)]);

        // Every square of the code, read at its middle.
        $matrix = Encoder::encode((string) $asset->id, ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
        $size = $matrix->getWidth();
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $rgb = imagecolorat($image, (int) (($x + .5) * 256 / $size), (int) (($y + .5) * 256 / $size));
                $this->assertSame($matrix->get($x, $y) === 1, ($rgb & 0xFF) < 128, "square $x,$y");
            }
        }
    }
}
