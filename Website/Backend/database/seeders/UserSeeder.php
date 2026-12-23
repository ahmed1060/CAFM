<?php

namespace Database\Seeders;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Str;

class UserSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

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
        $superAdmin = $this->createDemoUser([
            'first_name' => 'Super',
            'middle_name' => null,
            'last_name' => 'Admin',
            'email' => 'superadmin@tameer.com',
            'phone' => '+201000000000',
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);

        // Company Admin (UserRoleEnum::ADMIN — matrix "Admin", not super_admin or site_manager)
        $companyAdmin = $this->createDemoUser([
            'department_id' => null,
            'current_site_id' => $site->id,
            'first_name' => 'Admin',
            'middle_name' => null,
            'last_name' => 'User',
            'email' => 'admin@tameer.com',
            'phone' => '+201111111111',
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $companyAdmin->assignRole(UserRoleEnum::ADMIN);
        $this->attachSiteAsPrimary($companyAdmin, $site->id);

        // Create Site Manager for first site
        $siteManager = $this->createDemoUser([
            'department_id' => $facilitiesDept?->id ?? null,
            'current_site_id' => $site->id,
            'first_name' => 'Site',
            'middle_name' => null,
            'last_name' => 'Manager',
            'email' => 'manager@tameer.com',
            'phone' => '+201234567890',
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $siteManager->assignRole(UserRoleEnum::SITE_MANAGER);
        $site->update(['site_manager_id' => $siteManager->id]);
        $this->attachSiteAsPrimary($siteManager, $site->id);

        // Create Site Manager for second site (if exists)
        $secondSite = Site::skip(1)->first();
        if ($secondSite) {
            $secondSiteManager = $this->createDemoUser([
                'department_id' => $facilitiesDept?->id ?? null,
                'current_site_id' => $secondSite->id,
                'first_name' => 'Sara',
                'middle_name' => null,
                'last_name' => 'Ali',
                'email' => 'sara.ali@hospitalclient.com',
                'phone' => '+201987654321',
                'status' => UserStatusEnum::ACTIVE,
            ]);
            $secondSiteManager->assignRole(UserRoleEnum::SITE_MANAGER);
            $secondSite->update(['site_manager_id' => $secondSiteManager->id]);
            $this->attachSiteAsPrimary($secondSiteManager, $secondSite->id);
        }

        // Create Supervisor
        $supervisor = $this->createDemoUser([
            'department_id' => $maintenanceDept?->id ?? null,
            'current_site_id' => $site->id,
            'first_name' => 'Supervisor',
            'middle_name' => null,
            'last_name' => 'User',
            'email' => 'supervisor@tameer.com',
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $supervisor->assignRole(UserRoleEnum::SUPERVISOR);
        $this->attachSiteAsPrimary($supervisor, $site->id);

        // Create Technician
        $technician = $this->createDemoUser([
            'department_id' => $maintenanceDept?->id ?? null,
            'current_site_id' => $site->id,
            'first_name' => 'Technician',
            'middle_name' => null,
            'last_name' => 'User',
            'email' => 'technician@tameer.com',
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $technician->assignRole(UserRoleEnum::TECHNICIAN);
        $this->attachSiteAsPrimary($technician, $site->id);

        // Create Client User
        $clientUser = $this->createDemoUser([
            'department_id' => null, // Client users typically don't belong to a department
            'current_site_id' => $site->id,
            'first_name' => 'Client',
            'middle_name' => null,
            'last_name' => 'User',
            'email' => 'client@tameer.com',
            'phone' => '+201555555555',
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $clientUser->assignRole(UserRoleEnum::CLIENT_USER);
        $this->attachSiteAsPrimary($clientUser, $site->id);

        // Create additional users with different departments
        if ($cleaningDept) {
            $cleaningSupervisor = $this->createDemoUser([
                'department_id' => $cleaningDept->id,
                'current_site_id' => $site->id,
                'first_name' => 'Cleaning',
                'middle_name' => null,
                'last_name' => 'Supervisor',
                'email' => 'cleaning.supervisor@tameer.com',
                'status' => UserStatusEnum::ACTIVE,
            ]);
            $cleaningSupervisor->assignRole(UserRoleEnum::SUPERVISOR);
            $this->attachSiteAsPrimary($cleaningSupervisor, $site->id);
        }

        if ($securityDept) {
            $securityOfficer = $this->createDemoUser([
                'department_id' => $securityDept->id,
                'current_site_id' => $site->id,
                'first_name' => 'Security',
                'middle_name' => null,
                'last_name' => 'Officer',
                'email' => 'security.officer@tameer.com',
                'status' => UserStatusEnum::ACTIVE,
            ]);
            $securityOfficer->assignRole(UserRoleEnum::TECHNICIAN);
            $this->attachSiteAsPrimary($securityOfficer, $site->id);
        }

        if ($itDept) {
            $itTechnician = $this->createDemoUser([
                'department_id' => $itDept->id,
                'current_site_id' => $site->id,
                'first_name' => 'IT',
                'middle_name' => null,
                'last_name' => 'Technician',
                'email' => 'it.technician@tameer.com',
                'status' => UserStatusEnum::ACTIVE,
            ]);
            $itTechnician->assignRole(UserRoleEnum::TECHNICIAN);
            $this->attachSiteAsPrimary($itTechnician, $site->id);
        }

        $this->command?->info('Sample users created successfully.');
    }

    private function createDemoUser(array $attributes): User
    {
        $password = Str::password(24, symbols: false);
        $user = User::create([...$attributes, 'password' => $password]);
        $this->command?->line('Temporary password for '.$user->email.': '.$password);

        return $user;
    }

    /**
     * Attach a site to the user as primary (site_memberships with is_primary=true).
     *
     * Saving the user already writes the primary membership (User::booted), so attach() hit the
     * unique (user_id, site_id) key; syncWithoutDetaching updates that row instead.
     */
    private function attachSiteAsPrimary(User $user, int $siteId): void
    {
        $user->assignedSites()->syncWithoutDetaching([$siteId => [
            'is_primary' => true,
            'joined_at' => now(),
        ]]);
    }
}
