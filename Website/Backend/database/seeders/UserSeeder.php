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
            $this->command?->warn('No site found. Please run SiteSeeder first.');

            return;
        }

        // Super admin: no site and no department.
        $this->createDemoUser('Super', 'Admin', 'superadmin@tameer.com', UserRoleEnum::SUPER_ADMIN, phone: '+201000000000');

        // Company admin (UserRoleEnum::ADMIN, not super_admin or site_manager). An admin sees the
        // work of their own departments only, so the demo admin is in all of them.
        $this->createDemoUser('Admin', 'User', 'admin@tameer.com', UserRoleEnum::ADMIN, $site, ['MNT', 'HK', 'SEC', 'IT', 'FM'], '+201111111111');

        $siteManager = $this->createDemoUser('Site', 'Manager', 'manager@tameer.com', UserRoleEnum::SITE_MANAGER, $site, ['FM'], '+201234567890');
        $site->update(['site_manager_id' => $siteManager->id]);

        $secondSite = Site::skip(1)->first();
        if ($secondSite) {
            $secondManager = $this->createDemoUser('Sara', 'Ali', 'sara.ali@hospitalclient.com', UserRoleEnum::SITE_MANAGER, $secondSite, ['FM'], '+201987654321');
            $secondSite->update(['site_manager_id' => $secondManager->id]);
        }

        $this->createDemoUser('Supervisor', 'User', 'supervisor@tameer.com', UserRoleEnum::SUPERVISOR, $site, ['MNT']);
        $this->createDemoUser('Technician', 'User', 'technician@tameer.com', UserRoleEnum::TECHNICIAN, $site, ['MNT']);

        // Client users don't belong to a department.
        $this->createDemoUser('Client', 'User', 'client@tameer.com', UserRoleEnum::CLIENT_USER, $site, phone: '+201555555555');

        $this->createDemoUser('House Keeping', 'Supervisor', 'cleaning.supervisor@tameer.com', UserRoleEnum::SUPERVISOR, $site, ['HK']);
        $this->createDemoUser('Security', 'Officer', 'security.officer@tameer.com', UserRoleEnum::TECHNICIAN, $site, ['SEC']);
        $this->createDemoUser('IT', 'Technician', 'it.technician@tameer.com', UserRoleEnum::TECHNICIAN, $site, ['IT']);

        $this->command?->info('Sample users created successfully.');
    }

    /**
     * The site membership comes from `current_site_id` (the User model adds it on save).
     *
     * @param  list<string>  $departmentCodes  departments of the site's company, the main one first
     */
    private function createDemoUser(
        string $firstName,
        string $lastName,
        string $email,
        string $role,
        ?Site $site = null,
        array $departmentCodes = [],
        ?string $phone = null,
    ): User {
        $departmentIds = $site === null ? [] : Department::query()
            ->where('company_id', $site->company_id)
            ->whereIn('code', $departmentCodes)
            ->pluck('id', 'code');
        $departmentIds = collect($departmentCodes)->map(fn (string $code) => $departmentIds[$code] ?? null)->filter()->values();

        $password = Str::password(24, symbols: false);
        $user = User::create([
            'first_name' => $firstName,
            'middle_name' => null,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'status' => UserStatusEnum::ACTIVE,
            'current_site_id' => $site?->id,
            'department_id' => $departmentIds->first(),
            'password' => $password,
        ]);
        $user->assignRole($role);
        $user->assignedDepartments()->sync($departmentIds->all());

        $this->command?->line('Temporary password for '.$user->email.': '.$password);

        return $user;
    }
}
