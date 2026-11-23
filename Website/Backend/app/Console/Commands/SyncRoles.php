<?php

namespace App\Console\Commands;

use App\Enums\UserRoleEnum;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class SyncRoles extends Command
{
    protected $signature = 'roles:sync {--guard=web : Guard name used for roles}';

    protected $description = 'Create missing roles from UserRoleEnum (including super_admin).';

    public function handle(): int
    {
        $guard = (string) $this->option('guard');
        $created = 0;

        foreach (UserRoleEnum::all() as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => $guard]);
            if ($role->wasRecentlyCreated) {
                $created++;
            }
        }

        $this->info('Roles synced successfully.');
        $this->line('Created: ' . $created);

        return self::SUCCESS;
    }
}
