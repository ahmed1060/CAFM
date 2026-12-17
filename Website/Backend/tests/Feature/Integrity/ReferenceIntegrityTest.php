<?php

namespace Tests\Feature\Integrity;

use App\Enums\AssetCategoryLevelEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\SafetyCategoryEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Building;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkPermit;
use App\Models\Zone;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-33 (plan 1.E): references stay inside the tenant and point at live rows.
 */
class ReferenceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Site $site;

    private Site $otherSite;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = $this->makeSite('Gardenia');
        $this->otherSite = $this->makeSite('Lotus');
        $this->superAdmin = User::factory()->create(['status' => UserStatusEnum::ACTIVE, 'current_site_id' => $this->site->id]);
        $this->superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($this->superAdmin);
    }

    // INT-25: an id must point at a row that is still live (not deleted, not an archived site).
    public function test_references_to_deleted_rows_and_archived_sites_are_refused(): void
    {
        $category = $this->category('HVAC', AssetCategoryLevelEnum::CATEGORY);
        $asset = $this->asset($this->site, $category);
        $asset->delete();
        $this->otherSite->forceFill(['archived_at' => now()])->save();

        $this->postJson('/api/v1/checklists', [
            'asset_id' => $asset->id,
            'name' => ['en' => 'Check', 'ar' => 'فحص'],
            'frequency' => FrequencyEnum::MONTHLY,
        ])->assertStatus(422)->assertJsonValidationErrors('asset_id');

        $this->postJson('/api/v1/checklists', [
            'category_id' => $category->id,
            'site_ids' => [$this->otherSite->id],
            'name' => ['en' => 'Check', 'ar' => 'فحص'],
            'frequency' => FrequencyEnum::MONTHLY,
        ])->assertStatus(422)->assertJsonValidationErrors('site_ids.0');
    }

    // INT-03: categories form a tree of three levels with no loops, and a used one can't be deleted.
    public function test_asset_categories_keep_their_tree_and_are_not_deleted_while_used(): void
    {
        $top = $this->category('HVAC', AssetCategoryLevelEnum::CATEGORY);
        $sub = $this->category('Chillers', AssetCategoryLevelEnum::SUB_CATEGORY, $top);
        $type = $this->category('Screw chiller', AssetCategoryLevelEnum::TYPE, $sub);

        $this->putJson("/api/v1/asset-categories/{$top->id}", ['parent_id' => $type->id])
            ->assertStatus(422);
        $this->postJson('/api/v1/asset-categories', [
            'parent_id' => $top->id,
            'level' => AssetCategoryLevelEnum::TYPE,
            'name' => ['en' => 'Wrong level', 'ar' => 'خطأ'],
        ])->assertStatus(422);
        $this->postJson('/api/v1/asset-categories', [
            'parent_id' => $top->id,
            'level' => AssetCategoryLevelEnum::SUB_CATEGORY,
            'name' => ['en' => 'Pumps', 'ar' => 'مضخات'],
        ])->assertSuccessful();

        $this->asset($this->site, $type);
        $this->deleteJson("/api/v1/asset-categories/{$top->id}")
            ->assertStatus(422)->assertJsonValidationErrors('category');
        $this->assertNotNull(AssetCategory::query()->find($top->id));

        // A checklist's category, sub-category and type must be one chain.
        $otherTop = $this->category('Electrical', AssetCategoryLevelEnum::CATEGORY);
        $this->postJson('/api/v1/checklists', [
            'category_id' => $otherTop->id,
            'sub_category_id' => $sub->id,
            'site_ids' => [$this->site->id],
            'name' => ['en' => 'Check', 'ar' => 'فحص'],
            'frequency' => FrequencyEnum::MONTHLY,
        ])->assertStatus(422)->assertJsonValidationErrors('sub_category_id');
    }

    // INT-13: a zone or unit takes its site from its building, and moves with the building.
    public function test_zones_and_units_follow_their_buildings_site(): void
    {
        $building = Building::query()->create(['site_id' => $this->site->id, 'name' => ['en' => 'Tower', 'ar' => 'برج']]);

        $zoneId = $this->postJson('/api/v1/zones', [
            'site_id' => $this->otherSite->id,
            'building_id' => $building->id,
            'name' => ['en' => 'Lobby', 'ar' => 'ردهة'],
        ])->assertSuccessful()->json('data.id');
        $unitId = $this->postJson('/api/v1/units', [
            'site_id' => $this->otherSite->id,
            'building_id' => $building->id,
            'name' => ['en' => 'Shop 1', 'ar' => 'محل 1'],
        ])->assertSuccessful()->json('data.id');

        $this->assertSame($this->site->id, (int) Zone::query()->findOrFail($zoneId)->site_id);
        $this->assertSame($this->site->id, (int) Unit::query()->findOrFail($unitId)->site_id);

        $this->putJson("/api/v1/buildings/{$building->id}", ['site_id' => $this->otherSite->id])->assertOk();

        $this->assertSame($this->otherSite->id, (int) Zone::query()->findOrFail($zoneId)->site_id);
        $this->assertSame($this->otherSite->id, (int) Unit::query()->findOrFail($unitId)->site_id);
    }

    // INT-14: only the work order's own tasks can be ticked, and not once it is in review or closed.
    public function test_only_the_work_orders_own_tasks_can_be_changed_and_not_after_review(): void
    {
        $technician = User::factory()->create(['status' => UserStatusEnum::ACTIVE, 'current_site_id' => $this->site->id]);
        $technician->assignRole(UserRoleEnum::TECHNICIAN);
        $technician->assignedSites()->syncWithoutDetaching([$this->site->id => ['is_primary' => true, 'joined_at' => now()]]);

        [$order, $task] = $this->ppmOrder($technician);
        $stranger = $this->task(Checklist::query()->create([
            'site_id' => $this->site->id,
            'name' => ['en' => 'Other', 'ar' => 'أخرى'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]));
        Sanctum::actingAs($technician);

        $this->postJson("/api/v1/work-orders/{$order->id}/tasks/complete", [
            'tasks' => [['maintenance_task_id' => $stranger->id, 'completed' => true]],
        ])->assertStatus(422)->assertJsonValidationErrors('tasks');
        $this->putJson("/api/v1/work-orders/{$order->id}/tasks/{$stranger->id}")->assertNotFound();
        $this->assertSame(1, $order->maintenanceTasks()->count());

        $this->postJson("/api/v1/work-orders/{$order->id}/tasks/complete", [
            'tasks' => [['maintenance_task_id' => $task->id, 'completed' => true]],
        ])->assertOk();

        $order->forceFill(['status' => WorkOrderStatusEnum::PENDING_REVIEW])->save();
        $this->deleteJson("/api/v1/work-orders/{$order->id}/tasks/{$task->id}")
            ->assertStatus(422)->assertJsonValidationErrors('status');
        $this->assertTrue((bool) $order->maintenanceTasks()->first()->pivot->completed);
    }

    // INT-21: a work permit can be saved again with its own number.
    public function test_a_work_permit_keeps_its_own_number_on_update(): void
    {
        $permit = WorkPermit::query()->create([
            'site_id' => $this->site->id,
            'asset_category_id' => $this->category('HVAC', AssetCategoryLevelEnum::CATEGORY)->id,
            'checklist_number' => 'WP-0001',
            'name' => 'Roof work',
            'category' => SafetyCategoryEnum::all()[0],
        ]);

        $this->putJson("/api/v1/work-permits/{$permit->id}", ['checklist_number' => 'WP-0001', 'name' => 'Roof work 2'])
            ->assertOk();
    }

    /**
     * @return array{0: WorkOrder, 1: MaintenanceTask}
     */
    private function ppmOrder(User $assignee): array
    {
        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'خطة'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $this->site->id,
        ]);
        $order = WorkOrder::query()->create([
            'site_id' => $this->site->id,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => now()->toDateString(),
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Open PPM',
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'created_by' => $this->superAdmin->id,
            'assigned_to' => $assignee->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
        ]);
        $checklist = Checklist::query()->create([
            'site_id' => $this->site->id,
            'name' => ['en' => 'Checklist', 'ar' => 'قائمة'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);
        $plan->checklists()->attach($checklist->id);
        $task = $this->task($checklist);
        $order->maintenanceTasks()->attach($task->id, ['completed' => false]);

        return [$order, $task];
    }

    private function task(Checklist $checklist): MaintenanceTask
    {
        return MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'name' => ['en' => 'Check filter', 'ar' => 'فحص'],
            'required' => true,
            'order' => 1,
        ]);
    }

    private function category(string $name, int $level, ?AssetCategory $parent = null): AssetCategory
    {
        return AssetCategory::query()->create([
            'name' => ['en' => $name, 'ar' => $name],
            'level' => $level,
            'parent_id' => $parent?->id,
        ]);
    }

    private function asset(Site $site, AssetCategory $category): Asset
    {
        return Asset::query()->create([
            'serial_number' => 'AST-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Chiller', 'ar' => 'تشيلر'],
            'category_id' => $category->id,
            'site_id' => $site->id,
            'status' => 1,
        ]);
    }

    private function makeSite(string $name): Site
    {
        return Site::query()->create([
            'company_id' => $this->company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }
}
