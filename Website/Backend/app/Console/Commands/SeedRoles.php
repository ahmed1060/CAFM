<?php

namespace App\Console\Commands;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

class SeedRoles extends Command
{
    use ConfirmableTrait;

    protected $signature = 'seed:roles {--reset : Reset built-in roles to their default permissions}';

    protected $description = 'Seed the built-in web roles and their permissions';

    public function handle(RolePermissionSeeder $seeder): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $seeder->setCommand($this)->run(reset: (bool) $this->option('reset'));

        return self::SUCCESS;
    }
}
