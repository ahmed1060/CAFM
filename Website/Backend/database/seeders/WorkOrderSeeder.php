<?php

namespace Database\Seeders;

use App\Enums\ServiceTypeEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrderAssignment;
use App\Models\WorkOrderMedia;
use App\Models\WorkOrderPart;
use App\Models\WorkOrderStatusHistory;
use App\Services\CorrectiveWorkOrderService;
use App\Support\LegacyServiceTypes;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class WorkOrderSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     * Creates corrective work orders matching the dashboard list/detail UI examples:
     * - Pending Assignment (1), Open Requests (3), Pending Review (1), Closed (1)
     * - WO-2026-002 Security/Assigned, WO-2026-003 House Keeping/In Progress, WO-2026-004 Maintenance/On Hold with spare parts and SLA times.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $site = Site::first();
        if (! $site) {
            $this->command->warn('No sites found. Please run SiteSeeder first.');

            return;
        }

        $buildings = $this->ensureBuildingsAndFloors($site);
        // P1-31 (D1): a request belongs to a department of the site's company.
        $companyId = (int) $site->company_id;
        $departments = [
            'maintenance' => LegacyServiceTypes::departmentId($companyId, ServiceTypeEnum::MAINTENANCE),
            'security' => LegacyServiceTypes::departmentId($companyId, ServiceTypeEnum::SECURITY),
            'cleaning' => LegacyServiceTypes::departmentId($companyId, ServiceTypeEnum::CLEANING),
        ];
        $users = $this->ensureDemoUsers($site, $departments);

        Auth::login($users['admin']);

        $service = app(CorrectiveWorkOrderService::class);

        $base = [
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'site_id' => $site->id,
            'created_by' => $users['reporter1']->id,
            'reported_by' => $users['reporter1']->id,
        ];

        // 1. Pending Assignment (SUBMITTED) -> WO-2026-001
        $wo1 = $service->create(array_merge($base, [
            'building_id' => $buildings['A']->id,
            'floor_id' => $buildings['A_floor1']->id,
            'sub_location' => 'Reception',
            'department_id' => $departments['maintenance'],
            'priority' => WorkOrderPriorityEnum::HIGH,
            'description' => 'Urgent repair required at reception area.',
            'location' => 'Building A, Floor 1 - Reception',
        ]));

        // 2. Assigned - Security (Open) -> WO-2026-002
        $wo2 = $service->create(array_merge($base, [
            'building_id' => $buildings['C']->id,
            'floor_id' => $buildings['C_ground']->id,
            'sub_location' => 'Main Entrance',
            'department_id' => $departments['security'],
            'priority' => WorkOrderPriorityEnum::HIGH,
            'description' => 'Security camera malfunction at main entrance. No video feed.',
            'location' => 'Building C, Ground Floor - Main Entrance',
            'reported_by' => $users['reporter1']->id,
            'created_by' => $users['reporter1']->id,
        ]));
        $service->assign($wo2, $users['tech1']->id, $users['admin']->id);
        $wo2->update(['created_at' => Carbon::parse('2026-02-10 08:30:00')]);

        // 3. In Progress - Cleaning (Open) -> WO-2026-003
        $wo3 = $service->create(array_merge($base, [
            'building_id' => $buildings['B']->id,
            'floor_id' => $buildings['B_floor1']->id,
            'sub_location' => 'Cafeteria',
            'department_id' => $departments['cleaning'],
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Deep cleaning required in cafeteria after equipment maintenance.',
            'location' => 'Building B, Floor 1 - Cafeteria',
            'reported_by' => $users['reporter2']->id,
            'created_by' => $users['reporter2']->id,
        ]));
        $service->assign($wo3, $users['tech2']->id, $users['admin']->id);
        $service->start($wo3->fresh());
        $wo3->fresh()->update(['created_at' => Carbon::parse('2026-02-09 14:20:00')]);

        // 4. On Hold - Maintenance with spare parts (Open) -> WO-2026-004
        $wo4 = $service->create(array_merge($base, [
            'building_id' => $buildings['A']->id,
            'floor_id' => $buildings['A_floor1']->id,
            'sub_location' => 'Assembly Line 3',
            'department_id' => $departments['maintenance'],
            'priority' => WorkOrderPriorityEnum::HIGH,
            'description' => 'Conveyor belt motor needs replacement. Currently non-operational.',
            'location' => 'Building A, Floor 1 - Assembly Line 3',
            'reported_by' => $users['reporter3']->id,
            'created_by' => $users['reporter3']->id,
        ]));
        $service->assign($wo4, $users['tech3']->id, $users['admin']->id);
        $service->setResponding($wo4->fresh());
        $service->start($wo4->fresh());
        $service->setOnHold($wo4->fresh(), 'Spare Parts', 'Waiting for conveyor motor delivery.');

        $sparePartAt = Carbon::parse('2026-02-08 13:30:00');
        WorkOrderPart::create([
            'work_order_id' => $wo4->id,
            'description' => 'Conveyor Motor 3HP 220V',
            'status' => \App\Enums\WorkOrderPartStatusEnum::REQUESTED,
            'quantity' => 1,
            'reason' => 'Current motor burned due to overheating',
            'estimated_delivery' => '5 days',
            'requested_by' => $users['tech3']->id,
            'requested_at' => $sparePartAt,
        ]);

        $reportedAt = Carbon::parse('2026-02-08 11:00:00');
        $assignedAt = Carbon::parse('2026-02-08 11:20:00');
        $respondedAt = Carbon::parse('2026-02-08 11:45:00');
        $startedAt = Carbon::parse('2026-02-08 12:00:00');
        $onHoldAt = Carbon::parse('2026-02-08 13:30:00');

        $wo4->update([
            'created_at' => $reportedAt,
            'responded_at' => $respondedAt,
            'started_at' => $startedAt,
            'on_hold_started_at' => $onHoldAt,
            'sla_frozen_minutes' => 3600,
        ]);

        WorkOrderAssignment::where('work_order_id', $wo4->id)->update(['created_at' => $assignedAt]);

        WorkOrderStatusHistory::where('work_order_id', $wo4->id)->where('status', 2)->update(['created_at' => $assignedAt]);
        WorkOrderStatusHistory::where('work_order_id', $wo4->id)->where('status', 3)->update(['created_at' => $respondedAt]);
        WorkOrderStatusHistory::where('work_order_id', $wo4->id)->where('status', 4)->update(['created_at' => $startedAt]);
        WorkOrderStatusHistory::where('work_order_id', $wo4->id)->where('status', 5)->update(['created_at' => $onHoldAt]);

        // 5. Pending Review
        $wo5 = $service->create(array_merge($base, [
            'building_id' => $buildings['B']->id,
            'floor_id' => $buildings['B_floor1']->id,
            'sub_location' => 'Corridor',
            'department_id' => $departments['maintenance'],
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Light fixture replacement in corridor.',
            'location' => 'Building B, Floor 1 - Corridor',
        ]));
        $service->assign($wo5, $users['tech1']->id, $users['admin']->id);
        $service->start($wo5->fresh());
        $wo5 = $wo5->fresh();
        // Ensure at least one photo exists after started_at so completion validation passes
        WorkOrderMedia::create([
            'work_order_id' => $wo5->id,
            'file_url' => 'https://example.test/work-orders/'.$wo5->id.'/after-start.jpg',
            'uploaded_by' => $users['tech1']->id,
            'created_at' => ($wo5->started_at ?? now())->copy()->addMinute(),
            'updated_at' => ($wo5->started_at ?? now())->copy()->addMinute(),
        ]);
        $service->complete($wo5->fresh());

        // 6. Closed
        $wo6 = $service->create(array_merge($base, [
            'building_id' => $buildings['A']->id,
            'floor_id' => $buildings['A_floor1']->id,
            'sub_location' => 'Server Room',
            'department_id' => $departments['maintenance'],
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'AC filter replacement in server room completed.',
            'location' => 'Building A, Floor 1 - Server Room',
        ]));
        $service->assign($wo6, $users['tech2']->id, $users['admin']->id);
        $service->start($wo6->fresh());
        $wo6 = $wo6->fresh();
        // Ensure at least one photo exists after started_at so completion validation passes
        WorkOrderMedia::create([
            'work_order_id' => $wo6->id,
            'file_url' => 'https://example.test/work-orders/'.$wo6->id.'/after-start.jpg',
            'uploaded_by' => $users['tech2']->id,
            'created_at' => ($wo6->started_at ?? now())->copy()->addMinute(),
            'updated_at' => ($wo6->started_at ?? now())->copy()->addMinute(),
        ]);
        $service->complete($wo6->fresh());
        $service->close($wo6->fresh());

        $this->command->info('Corrective work order seed data created (Pending Assignment, Open x3, Pending Review, Closed).');
    }

    /** @return array<string, Building|Floor> */
    private function ensureBuildingsAndFloors(Site $site): array
    {
        $out = [];

        foreach (['A' => 'Building A', 'B' => 'Building B', 'C' => 'Building C'] as $key => $name) {
            $building = Building::where('site_id', $site->id)->where('name->en', $name)->first();
            if (! $building) {
                $building = Building::create([
                    'site_id' => $site->id,
                    'name' => ['en' => $name, 'ar' => $name],
                    'description' => ['en' => null, 'ar' => null],
                ]);
            }
            $out[$key] = $building;

            $ground = Floor::where('building_id', $building->id)->where('name->en', 'Ground Floor')->first();
            if (! $ground) {
                $ground = Floor::create([
                    'building_id' => $building->id,
                    'name' => ['en' => 'Ground Floor', 'ar' => 'الطابق الأرضي'],
                    'description' => ['en' => null, 'ar' => null],
                ]);
            }
            $floor1 = Floor::where('building_id', $building->id)->where('name->en', 'Floor 1')->first();
            if (! $floor1) {
                $floor1 = Floor::create([
                    'building_id' => $building->id,
                    'name' => ['en' => 'Floor 1', 'ar' => 'الطابق 1'],
                    'description' => ['en' => null, 'ar' => null],
                ]);
            }

            $out[$key . '_ground'] = $ground;
            $out[$key . '_floor1'] = $floor1;
        }

        return $out;
    }

    /**
     * @param  array<string, int>  $departments
     * @return array<string, User>
     */
    private function ensureDemoUsers(Site $site, array $departments): array
    {
        $admin = User::whereHas('roles', fn ($q) => $q->where('name', UserRoleEnum::SITE_MANAGER))
            ->whereHas('assignedSites', fn ($q) => $q->where('sites.id', $site->id))
            ->first();

        if (! $admin) {
            $admin = User::whereHas('assignedSites', fn ($q) => $q->where('sites.id', $site->id))->first();
        }

        $createUser = function (string $firstName, string $lastName, string $email, string $role, array $departmentIds = []) use ($site): User {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'department_id' => $departmentIds[0] ?? null,
                    'current_site_id' => $site->id,
                    'first_name' => $firstName,
                    'middle_name' => null,
                    'last_name' => $lastName,
                    'phone' => '+971500000000',
                    'password' => Str::password(24),
                    'status' => UserStatusEnum::ACTIVE,
                ]
            );
            if (! $user->hasRole($role)) {
                $user->assignRole($role);
            }
            $user->assignedSites()->syncWithoutDetaching([
                $site->id => ['is_primary' => true, 'joined_at' => now()],
            ]);

            $user->assignedDepartments()->syncWithoutDetaching(array_unique($departmentIds));

            return $user;
        };

        $reporters = [
            'reporter1' => $createUser('Mohammed', 'Ali', 'mohammed.ali@tameer.com', UserRoleEnum::CLIENT_USER),
            'reporter2' => $createUser('Fatima', 'Al-Zaabi', 'fatima.alzaabi@tameer.com', UserRoleEnum::CLIENT_USER),
            'reporter3' => $createUser('Sarah', 'Al-Mansoori', 'sarah.almansoori@tameer.com', UserRoleEnum::CLIENT_USER),
        ];

        $techs = [
            'tech1' => $createUser('Omar', 'Abdullah', 'omar.abdullah@tameer.com', UserRoleEnum::TECHNICIAN, [$departments['security'], $departments['maintenance']]),
            'tech2' => $createUser('Khalid', 'Ibrahim', 'khalid.ibrahim@tameer.com', UserRoleEnum::TECHNICIAN, [$departments['cleaning'], $departments['maintenance']]),
            'tech3' => $createUser('Youssef', 'Ahmed', 'youssef.ahmed@tameer.com', UserRoleEnum::TECHNICIAN, [$departments['maintenance']]),
        ];

        return array_merge(
            ['admin' => $admin ?? $reporters['reporter1']],
            $reporters,
            $techs
        );
    }
}
