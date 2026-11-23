<?php

namespace Tests\Unit;

use App\Services\MediaService;
use Tests\TestCase;

class MediaServiceEnsureTmpTest extends TestCase
{
    public function test_ensure_tmp_disk_ready_creates_tmp_directory(): void
    {
        MediaService::ensureTmpDiskReady();

        $this->assertDirectoryExists(storage_path('app/tmp'));
    }
}
