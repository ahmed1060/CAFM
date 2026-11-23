<?php

namespace Database\Seeders;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $site = Site::first();

        if (! $site) {
            $this->command->warn('No site found. Please run SiteSeeder first.');

            return;
        }

        // Fetch departments
        $maintenanceDept = Department::where('name->en', 'Maintenance')->first();
        $cleaningDept = Department::where('name->en', 'Cleaning')->first();
        $securityDept = Department::where('name->en', 'Security')->first();
        $itDept = Department::where('name->en', 'IT Support')->first();
        $facilitiesDept = Department::where('name->en', 'Facilities Management')->first();

        // Create Super Admin (Global Admin - no site_id)
        $superAdmin = User::create([
            'first_name' => 'Super',
            'middle_name' => null,
            'last_name' => 'Admin',
            'email' => 'superadmin@tameer.com',
            'phone' => '+201000000000',
            'password' => Hash::make('password'),
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);

        // Company Admin (UserRoleEnum::ADMIN — matrix "Admin", not super_admin or site_manager)
        $companyAdmin = User::create([
            'department_id' => null,
            'current_site_id' => $site->id,
            'first_name' => 'Admin',
            'middle_name' => null,
            'last_name' => 'User',
            'email' => 'admin@tameer.com',
            'phone' => '+201111111111',
            'password' => Hash::make('password'),
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $companyAdmin->assignRole(UserRoleEnum::ADMIN);
        $this->attachSiteAsPrimary($companyAdmin, $site->id);

        // Create Site Manager for first site
        $siteManager = User::create([
            'department_id' => $facilitiesDept?->id ?? null,
            'current_site_id' => $site->id,
            'first_name' => 'Site',
            'middle_name' => null,
            'last_name' => 'Manager',
            'email' => 'manager@tameer.com',
            'phone' => '+201234567890',
            'password' => Hash::make('password'),
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $siteManager->assignRole(UserRoleEnum::SITE_MANAGER);
        $site->update(['site_manager_id' => $siteManager->id]);
        $this->attachSiteAsPrimary($siteManager, $site->id);

        // Create Site Manager for second site (if exists)
        $secondSite = Site::skip(1)->first();
        if ($secondSite) {
            $secondSiteManager = User::create([
                'department_id' => $facilitiesDept?->id ?? null,
                'current_site_id' => $secondSite->id,
                'first_name' => 'Sara',
                'middle_name' => null,
                'last_name' => 'Ali',
                'email' => 'sara.ali@hospitalclient.com',
                'phone' => '+201987654321',
                'password' => Hash::make('password'),
                'status' => UserStatusEnum::ACTIVE,
            ]);
            $secondSiteManager->assignRole(UserRoleEnum::SITE_MANAGER);
            $secondSite->update(['site_manager_id' => $secondSiteManager->id]);
            $this->attachSiteAsPrimary($secondSiteManager, $secondSite->id);
        }

        // Create Supervisor
        $supervisor = User::create([
            'department_id' => $maintenanceDept?->id ?? null,
            'current_site_id' => $site->id,
            'first_name' => 'Supervisor',
            'middle_name' => null,
            'last_name' => 'User',
            'email' => 'supervisor@tameer.com',
            'password' => Hash::make('password'),
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $supervisor->assignRole(UserRoleEnum::SUPERVISOR);
        $this->attachSiteAsPrimary($supervisor, $site->id);

        // Create Technician
        $technician = User::create([
            'department_id' => $maintenanceDept?->id ?? null,
            'current_site_id' => $site->id,
            'first_name' => 'Technician',
            'middle_name' => null,
            'last_name' => 'User',
            'email' => 'technician@tameer.com',
            'password' => Hash::make('password'),
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $technician->assignRole(UserRoleEnum::TECHNICIAN);
        $this->attachSiteAsPrimary($technician, $site->id);

        // Create Client User
        $clientUser = User::create([
            'department_id' => null, // Client users typically don't belong to a department
            'current_site_id' => $site->id,
            'first_name' => 'Client',
            'middle_name' => null,
            'last_name' => 'User',
            'email' => 'client@tameer.com',
            'phone' => '+201555555555',
            'password' => Hash::make('password'),
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $clientUser->assignRole(UserRoleEnum::CLIENT_USER);
        $this->attachSiteAsPrimary($clientUser, $site->id);

        // Create additional users with different departments
        if ($cleaningDept) {
            $cleaningSupervisor = User::create([
                'department_id' => $cleaningDept->id,
                'current_site_id' => $site->id,
                'first_name' => 'Cleaning',
                'middle_name' => null,
                'last_name' => 'Supervisor',
                'email' => 'cleaning.supervisor@tameer.com',
                'password' => Hash::make('password'),
                'status' => UserStatusEnum::ACTIVE,
            ]);
            $cleaningSupervisor->assignRole(UserRoleEnum::SUPERVISOR);
            $this->attachSiteAsPrimary($cleaningSupervisor, $site->id);
        }

        if ($securityDept) {
            $securityOfficer = User::create([
                'department_id' => $securityDept->id,
                'current_site_id' => $site->id,
                'first_name' => 'Security',
                'middle_name' => null,
                'last_name' => 'Officer',
                'email' => 'security.officer@tameer.com',
                'password' => Hash::make('password'),
                'status' => UserStatusEnum::ACTIVE,
            ]);
            $securityOfficer->assignRole(UserRoleEnum::TECHNICIAN);
            $this->attachSiteAsPrimary($securityOfficer, $site->id);
        }

        if ($itDept) {
            $itTechnician = User::create([
                'department_id' => $itDept->id,
                'current_site_id' => $site->id,
                'first_name' => 'IT',
                'middle_name' => null,
                'last_name' => 'Technician',
                'email' => 'it.technician@tameer.com',
                'password' => Hash::make('password'),
                'status' => UserStatusEnum::ACTIVE,
            ]);
            $itTechnician->assignRole(UserRoleEnum::TECHNICIAN);
            $this->attachSiteAsPrimary($itTechnician, $site->id);
        }

        $this->command->info('Sample users created successfully!');
        $this->command->info('');
        $this->command->info('=== Test Credentials ===');
        $this->command->info('Super Admin: superadmin@tameer.com / password');
        $this->command->info('Company Admin (admin role): admin@tameer.com / password');
        $this->command->info('Site Manager: manager@tameer.com / password');
        $this->command->info('Supervisor: supervisor@tameer.com / password');
        $this->command->info('Technician: technician@tameer.com / password');
        $this->command->info('Client User: client@tameer.com / password');
        $this->command->info('');
        $this->command->info('Default password for all users: password');
    }

    /**
     * Attach a site to the user as primary (site_memberships with is_primary=true).
     */
    private function attachSiteAsPrimary(User $user, int $siteId): void
    {
        $user->assignedSites()->attach($siteId, [
            'is_primary' => true,
            'joined_at' => now(),
        ]);
    }
}
