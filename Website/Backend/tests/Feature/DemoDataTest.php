<?php

namespace Tests\Feature;

use App\Enums\PpmPlanStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\AssetCategory;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Department;
use App\Models\Notification;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\SiteServiceSla;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SeedWorkOrder7TasksSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The demo data (`php artisan db:seed`) loads on an empty database and follows today's rules:
 * departments belong to a company, plans have a checklist, sites have their asset categories.
 */
class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_data_loads_and_follows_the_rules(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Every company has its own departments, offered at its sites, each with an SLA.
        $this->assertSame(0, Department::query()->whereNull('company_id')->orWhereNull('code')->count());
        foreach (Company::query()->get() as $company) {
            $this->assertEqualsCanonicalizing(
                ['MNT', 'HK', 'SEC', 'IT', 'FM'],
                Department::query()->where('company_id', $company->id)->pluck('code')->all(),
            );
        }
        $this->assertSame(0, SiteServiceSla::query()->whereNull('department_id')->count());
        foreach (Site::query()->get() as $site) {
            $this->assertSame(5 * 4, $site->serviceSlas()->count());
            $this->assertSame(AssetCategory::query()->count(), $site->assetCategories()->count());
        }

        // Users: one membership at their site, and staff work in departments of that site's company.
        $users = User::query()->where('is_system', false)->with(['roles', 'assignedSites', 'assignedDepartments'])->get();
        foreach ($users as $user) {
            if ($user->hasRole(UserRoleEnum::SUPER_ADMIN)) {
                continue;
            }
            $this->assertSame([$user->current_site_id], $user->assignedSites->pluck('id')->all(), $user->email);
            if ($user->hasRole(UserRoleEnum::CLIENT_USER)) {
                continue;
            }
            $this->assertNotEmpty($user->assignedDepartments, $user->email);
            $this->assertSame(
                [$user->assignedSites->first()->company_id],
                $user->assignedDepartments->pluck('company_id')->unique()->values()->all(),
                $user->email,
            );
        }

        // Requests: a technician is in the department of the work they were given.
        $assigned = WorkOrder::query()->whereNotNull('assigned_to')->get();
        $this->assertNotEmpty($assigned);
        foreach ($assigned as $workOrder) {
            $technician = $users->firstWhere('id', $workOrder->assigned_to);
            $this->assertContains((int) $workOrder->department_id, $technician->getAssignedDepartmentIds(), $workOrder->wo_number);
        }

        // Plans: a department, and a checklist that has tasks.
        $plans = PpmPlan::query()->with('checklists.maintenanceTasks')->get();
        $this->assertNotEmpty($plans);
        foreach ($plans as $plan) {
            $this->assertNotNull($plan->department_id, $plan->plan_number);
            $this->assertNotEmpty($plan->checklists->flatMap->maintenanceTasks, $plan->plan_number);
        }
        $this->assertSame(0, Checklist::query()->whereDoesntHave('sites')->count());

        // No notification of the demo data came out in one language only.
        $this->assertNotSame(0, Notification::query()->count());
        $this->assertSame(0, Notification::query()->whereRaw("title->>'$.en' = title->>'$.ar'")->count());
        $this->assertSame(0, Notification::query()->whereRaw("content->>'$.en' = content->>'$.ar'")->count());
    }

    public function test_the_plan_due_today_makes_a_work_order_with_tasks(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Artisan::call('ppm:generate-work-orders'));

        $plan = PpmPlan::query()->where('plan_number', 'PPM-2026-000')->sole();
        $this->assertSame(PpmPlanStatusEnum::ACTIVE, (int) $plan->status);
        $workOrder = WorkOrder::query()->where('work_order_type', WorkOrderTypeEnum::PPM)->where('ppm_plan_id', $plan->id)->sole();
        $this->assertGreaterThan(0, DB::table('work_order_maintenance_tasks')->where('work_order_id', $workOrder->id)->count());
    }

    /** It read a column (ppm_checklists.ppm_plan_id) that no longer exists. */
    public function test_the_work_order_7_seeder_links_the_plans_tasks(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(SeedWorkOrder7TasksSeeder::class);

        $workOrder = WorkOrder::query()->findOrFail(7);
        $this->assertGreaterThan(0, $workOrder->maintenanceTasks()->count());
        $this->assertTrue(User::query()->findOrFail($workOrder->assigned_to)->hasRole(UserRoleEnum::TECHNICIAN));
    }
}
