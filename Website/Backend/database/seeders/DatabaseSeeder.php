<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DatabaseSeeder extends DemoSeeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $this->call([
            RolePermissionSeeder::class,
            CompanySeeder::class,
            SiteSeeder::class,
            BuildingSeeder::class,
            FloorSeeder::class,
            ZoneSeeder::class,
            DepartmentSeeder::class,
            SiteServiceSlaSeeder::class,
            UserSeeder::class,
            AssetCategorySeeder::class,
            AssetSeeder::class,
            AssetMediaSeeder::class,
            PpmPlanSeeder::class,
            ChecklistSeeder::class,
            MaintenanceTaskSeeder::class,
            IncidentSeeder::class,
            WorkOrderSeeder::class,
            WorkOrderMaintenanceTaskSeeder::class,
            WorkPermitSeeder::class,
            WorkPermitTaskSeeder::class,
        ]);
    }
}
