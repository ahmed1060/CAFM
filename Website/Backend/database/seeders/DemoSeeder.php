<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

abstract class DemoSeeder extends Seeder
{
    protected function ensureNotProduction(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException(class_basename(static::class).' is disabled in production.');
        }
    }
}
