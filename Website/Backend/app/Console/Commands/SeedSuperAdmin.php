<?php

namespace App\Console\Commands;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SeedSuperAdmin extends Command
{
    protected $signature = 'seed:super-admin';

    protected $description = 'Run RolePermissionSeeder then create the super admin user if not exists.';

    public function handle(): int
    {
        $this->info('Running RolePermissionSeeder (roles & permissions)...');
        $this->call('db:seed', ['--class' => RolePermissionSeeder::class]);
        $this->info('Roles and permissions seeded.');

        $email = 'superadmin@tameer.com';

        if (User::where('email', $email)->exists()) {
            $this->warn("Super admin [{$email}] already exists. Skipping.");

            return self::SUCCESS;
        }

        $superAdmin = User::create([
            'first_name' => 'Super',
            'middle_name' => null,
            'last_name' => 'Admin',
            'email' => $email,
            'phone' => '+201000000000',
            'password' => Hash::make('password'),
            'status' => UserStatusEnum::ACTIVE,
        ]);

        $superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);

        $this->info('Super admin created successfully.');
        $this->line('  Email   : ' . $email);
        $this->line('  Password: password');

        return self::SUCCESS;
    }
}
