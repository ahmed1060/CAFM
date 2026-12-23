<?php

namespace App\Console\Commands;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\Console\Output\OutputInterface;

class SeedSuperAdmin extends Command
{
    protected $signature = 'seed:super-admin {--email= : Email address of the development super admin}';

    protected $description = 'Seed roles and create a development super admin if the email is unused.';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('seed:super-admin is disabled in production.');

            return self::FAILURE;
        }

        $email = $this->option('email') ?? $this->ask('Development super admin email');
        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255'])->fails()) {
            $this->error('Provide a valid email address with --email.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->warn('That email is already in use. Skipping account creation.');

            return self::SUCCESS;
        }

        if ($this->call('db:seed', ['--class' => RolePermissionSeeder::class]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $password = Str::password(24);
        DB::transaction(function () use ($email, $password) {
            $superAdmin = User::create([
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'email' => $email,
                'password' => $password,
                'status' => UserStatusEnum::ACTIVE,
            ]);

            $superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);
        });

        $this->info('Super admin created successfully.');
        $this->output->writeln('Temporary password: '.$password, OutputInterface::OUTPUT_RAW);
        $this->line('At first sign-in, change it in Settings > General > Change Password.');

        return self::SUCCESS;
    }
}
