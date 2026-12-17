<?php

namespace Tests\Unit;

use App\Services\MediaService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MediaServiceEnsureTmpTest extends TestCase
{
    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        // P1-36 (TEST-07): work in a throwaway storage folder, not the real one.
        $this->storage = sys_get_temp_dir().'/cafm-storage-'.bin2hex(random_bytes(6));
        $this->app->useStoragePath($this->storage);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    public function test_ensure_tmp_disk_ready_creates_tmp_directory(): void
    {
        $this->assertDirectoryDoesNotExist($this->storage.'/app/tmp');

        MediaService::ensureTmpDiskReady();

        $this->assertDirectoryExists($this->storage.'/app/tmp');
    }
}
