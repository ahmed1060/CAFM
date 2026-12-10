<?php

namespace Tests\Fixtures;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefreshDatabaseProbeTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_setup_completed(): void
    {
        $this->assertDatabaseHas('migrations', ['batch' => 1]);
    }
}
