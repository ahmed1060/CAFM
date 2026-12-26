<?php

namespace Tests\Feature\Industrial;

use App\Enums\PermissionEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteDomainEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPartStatusEnum as S;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\AssetSparePart;
use App\Models\Site;
use App\Models\SparePartMovement;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Services\Industrial\SparePartCatalogService;
use App\Services\Industrial\StockService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Warehouse, part 2 (step 5.1, decisions Q1 and Q2 of docs/v7/WAREHOUSE-DESIGN.md): the store
 * keeper, what they may do, and who hands parts out on a site with and without one.
 */
class StoreKeeperTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    private Site $site;

    private Asset $machine;

    private User $admin;

    private AssetSparePart $place;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->site = $this->makeSite();
        $this->machine = $this->makeMachine($this->site);
        $this->admin = $this->makeUser(UserRoleEnum::SUPER_ADMIN, $this->site);
        $this->place = app(SparePartCatalogService::class)->addToMachine($this->machine, [
            'part_number' => 'ROLL-1', 'description' => 'Seaming roll', 'maker' => 'MakerCo',
        ], $this->admin);
        app(StockService::class)->count($this->place->sparePart, $this->site->id, 10, 'First count', $this->admin->id);
    }

    private function keeper(?Site $site = null): User
    {
        return $this->makeUser(UserRoleEnum::STORE_KEEPER, $site ?? $this->site);
    }

    /** A site manager approves without being tied to a department. */
    private function approver(): User
    {
        return $this->makeUser(UserRoleEnum::SITE_MANAGER, $this->site);
    }

    /** @param  array<string, mixed>  $attrs */
    private function part(int $status = S::APPROVED, float $quantity = 2, array $attrs = []): WorkOrderPart
    {
        $workOrder = WorkOrder::query()->create([
            'site_id' => $this->site->id,
            'department_id' => $this->makeDepartment($this->site, 'M'.Str::random(5))->id,
            'asset_id' => $this->machine->id,
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Roll worn',
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'created_by' => $this->admin->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ]);

        return WorkOrderPart::query()->create($attrs + [
            'work_order_id' => $workOrder->id,
            'asset_id' => $this->machine->id,
            'spare_part_id' => $this->place->spare_part_id,
            'part_number' => 'ROLL-1',
            'description' => 'Seaming roll',
            'quantity' => $quantity,
            'unit' => 'pcs',
            'status' => $status,
            'requested_by' => $this->admin->id,
            'requested_at' => now(),
            'approved_at' => $status === S::REQUESTED ? null : now(),
        ]);
    }

    private function move(WorkOrderPart $part, string $action, array $data = []): TestResponse
    {
        return $this->postJson("/api/v1/work-order-parts/{$part->id}/{$action}", $data);
    }

    private function waiting(string $state, ?Site $site = null): TestResponse
    {
        return $this->getJson('/api/v1/warehouse/requests?site_id='.($site ?? $this->site)->id.'&state='.$state);
    }

    // ---- What the keeper may do ---------------------------------------------------------------

    public function test_the_keeper_counts_receives_issues_and_takes_back_at_their_site(): void
    {
        $id = $this->place->spare_part_id;
        Sanctum::actingAs($this->keeper());

        $this->getJson("/api/v1/parts-catalog?site_id={$this->site->id}")->assertOk()->assertJsonPath('data.0.stock.quantity_on_hand', 10);
        $this->putJson("/api/v1/parts-catalog/{$id}/stock", [
            'site_id' => $this->site->id, 'quantity_on_hand' => 8, 'min_stock' => 3, 'location' => 'A-1', 'reason' => 'Two broken',
        ])->assertOk()->assertJsonPath('data.stock.location', 'A-1');
        $this->postJson("/api/v1/parts-catalog/{$id}/receive", ['site_id' => $this->site->id, 'quantity' => 4])
            ->assertOk()->assertJsonPath('data.stock.quantity_on_hand', 12);
        $part = $this->part();
        $this->move($part, 'issue')->assertOk()->assertJsonPath('data.can.return', true)->assertJsonPath('data.can.approve', false);
        $this->move($part, 'return', ['quantity' => 2])->assertOk();
        $this->getJson("/api/v1/parts-catalog/{$id}/movements?site_id={$this->site->id}")->assertOk()->assertJsonCount(5, 'data');
    }

    public function test_the_keeper_does_nothing_else(): void
    {
        $id = $this->place->spare_part_id;
        Sanctum::actingAs($this->keeper());

        $this->move($this->part(S::REQUESTED), 'approve')->assertForbidden();
        $this->move($this->part(), 'reject', ['note' => 'No'])->assertForbidden();
        $this->postJson("/api/v1/parts-catalog/{$id}/suppliers", ['name' => 'X'])->assertForbidden();
        $this->getJson('/api/v1/parts-catalog/template')->assertForbidden();
        $this->postJson("/api/v1/assets/{$this->machine->id}/spare-parts", ['part_number' => 'P'])->assertForbidden();
        foreach (['sites', 'assets', 'users', 'corrective-work-orders'] as $list) {
            $this->assertContains($this->getJson("/api/v1/{$list}")->status(), [403, 404], $list);
        }
    }

    public function test_a_keeper_of_another_site_reaches_nothing_here(): void
    {
        $other = Site::query()->create([
            'company_id' => $this->site->company_id, 'name' => ['en' => 'Plant B', 'ar' => 'Plant B'],
            'status' => $this->site->status, 'site_domain' => SiteDomainEnum::INDUSTRIAL,
        ]);
        $id = $this->place->spare_part_id;
        $part = $this->part();
        Sanctum::actingAs($this->keeper($other));

        $this->waiting('to_issue')->assertForbidden();
        $this->getJson("/api/v1/parts-catalog?site_id={$this->site->id}")->assertForbidden();
        $this->postJson("/api/v1/parts-catalog/{$id}/receive", ['site_id' => $this->site->id, 'quantity' => 1])->assertForbidden();
        $this->move($part, 'issue')->assertForbidden();
        $this->getJson('/api/v1/warehouse/sites')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $other->id);
    }

    // ---- Who hands parts out ------------------------------------------------------------------

    public function test_the_approver_issues_only_where_there_is_no_keeper(): void
    {
        $approver = $this->approver();
        Sanctum::actingAs($approver);
        $first = $this->part();
        $this->move($first, 'issue')->assertOk();

        $keeper = $this->keeper();
        $second = $this->part();
        $this->move($second, 'issue')->assertForbidden()->assertJsonFragment(['message' => 'This site has a store keeper: they hand out its parts and take them back.']);
        $this->move($first, 'return', ['quantity' => 1])->assertForbidden();
        $this->getJson("/api/v1/work-orders/{$second->work_order_id}/parts")->assertOk()
            ->assertJsonPath('data.0.can.issue', false)->assertJsonPath('data.0.can.reject', true);

        // The keeper left: the site must not be stuck.
        $keeper->update(['status' => UserStatusEnum::INACTIVE]);
        $this->move($second, 'issue')->assertOk();
    }

    public function test_the_super_admin_can_always_issue(): void
    {
        $this->keeper();
        Sanctum::actingAs($this->admin);
        $this->move($this->part(), 'issue')->assertOk();
    }

    public function test_supervisors_given_the_warehouse_permissions_work_only_where_there_is_no_keeper(): void
    {
        Role::findByName(UserRoleEnum::SUPERVISOR, 'web')->revokePermissionTo(PermissionEnum::WORK_ORDER_PARTS_APPROVE);
        Role::findByName(UserRoleEnum::SUPERVISOR, 'web')->givePermissionTo([PermissionEnum::WAREHOUSE_VIEW, PermissionEnum::WAREHOUSE_MOVE]);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, $this->site);
        $parts = [$this->part(), $this->part()];
        foreach ($parts as $part) {
            $supervisor->assignedDepartments()->syncWithoutDetaching([$part->workOrder->department_id]);
        }
        Sanctum::actingAs($supervisor);

        $this->move($parts[0], 'issue')->assertOk();
        $this->keeper();
        $this->move($parts[1], 'issue')->assertForbidden();
    }

    public function test_a_facility_part_is_issued_by_its_approver_even_where_there_is_a_keeper(): void
    {
        $keeper = $this->keeper();
        $part = $this->part(attrs: ['spare_part_id' => null]);
        Sanctum::actingAs($keeper);
        $this->move($part, 'issue')->assertForbidden();
        $this->waiting('to_issue')->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($this->approver());
        $this->move($part, 'issue')->assertOk();
    }

    // ---- The counter --------------------------------------------------------------------------

    public function test_the_counter_lists_what_to_issue_first_approved_first_and_what_may_come_back(): void
    {
        $late = $this->part(quantity: 9);
        $early = $this->part(quantity: 3, attrs: ['approved_at' => now()->subDay()]);
        $this->part(S::REQUESTED);
        $closed = $this->part();
        $closed->workOrder->update(['status' => WorkOrderStatusEnum::CLOSED]);
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN, $this->site);
        $early->workOrder->update(['assigned_to' => $technician->id]);
        Sanctum::actingAs($this->keeper());

        $this->waiting('to_issue')->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $early->id)
            ->assertJsonPath('data.0.can.issue', true)
            ->assertJsonPath('data.0.stock.enough', true)
            ->assertJsonPath('data.0.maker', 'MakerCo')
            ->assertJsonPath('data.0.work_order.wo_number', $early->workOrder->wo_number)
            ->assertJsonPath('data.0.work_order.assigned_to.id', $technician->id)
            ->assertJsonPath('data.1.id', $late->id)
            ->assertJsonPath('data.1.stock.enough', false);

        $this->move($early, 'issue')->assertOk();
        $this->waiting('to_return')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.returnable', 3);
        WorkOrderPart::query()->whereKey($early->id)->update(['status' => S::USED, 'quantity_used' => 3]);
        $this->waiting('to_return')->assertOk()->assertJsonPath('meta.total', 0);
        WorkOrderPart::query()->whereKey($early->id)->update(['quantity_used' => 1]);
        $early->workOrder->update(['status' => WorkOrderStatusEnum::CLOSED]);
        $this->waiting('to_return')->assertOk()->assertJsonPath('data.0.returnable', 2)->assertJsonPath('data.0.can.return', true);
        $this->move($early, 'return', ['quantity' => 2])->assertOk();
        $this->waiting('to_return')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_the_site_manager_sees_the_warehouse_and_changes_nothing(): void
    {
        $this->keeper();
        $this->part();
        $id = $this->place->spare_part_id;
        Sanctum::actingAs($this->approver());

        $this->waiting('to_issue')->assertOk()->assertJsonPath('data.0.can.issue', false);
        $this->getJson("/api/v1/parts-catalog/{$id}/movements?site_id={$this->site->id}")->assertOk();
        $this->postJson("/api/v1/parts-catalog/{$id}/receive", ['site_id' => $this->site->id, 'quantity' => 1])->assertForbidden();
        $this->putJson("/api/v1/parts-catalog/{$id}/stock", ['site_id' => $this->site->id, 'min_stock' => 1])->assertForbidden();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, $this->site));
        $this->waiting('to_issue')->assertForbidden();
    }

    public function test_a_facility_site_is_not_in_the_warehouses_list(): void
    {
        $facility = $this->makeSite('Tower', SiteDomainEnum::FACILITY);
        Sanctum::actingAs($this->admin);
        $ids = $this->getJson('/api/v1/warehouse/sites')->assertOk()->json('data.*.id');
        $this->assertContains($this->site->id, $ids);
        $this->assertNotContains($facility->id, $ids);
    }

    // ---- The machine's form -------------------------------------------------------------------

    public function test_who_manages_parts_without_counting_may_only_send_the_number_back(): void
    {
        $manager = $this->approver();
        $manager->givePermissionTo(PermissionEnum::SPARE_PARTS_MANAGE);
        Sanctum::actingAs($manager);
        $lines = SparePartMovement::query()->count();

        $this->patchJson("/api/v1/asset-spare-parts/{$this->place->id}", ['quantity_on_hand' => 99, 'note' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity_on_hand');
        $this->assertNull($this->place->fresh()->note);
        $this->patchJson("/api/v1/asset-spare-parts/{$this->place->id}", ['quantity_on_hand' => 10, 'min_stock' => 4, 'note' => 'x'])
            ->assertOk()->assertJsonPath('data.stock.min_stock', 4)->assertJsonPath('data.stock.quantity_on_hand', 10);
        $this->postJson("/api/v1/assets/{$this->machine->id}/spare-parts", ['part_number' => 'NEW-1', 'description' => 'New', 'quantity_on_hand' => 5])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity_on_hand');
        $this->postJson("/api/v1/assets/{$this->machine->id}/spare-parts", ['part_number' => 'NEW-1', 'description' => 'New', 'quantity_on_hand' => null])->assertCreated();
        $this->assertSame($lines, SparePartMovement::query()->count());
    }

    // ---- The role -----------------------------------------------------------------------------

    public function test_a_keeper_is_made_with_a_site_and_needs_no_department(): void
    {
        Sanctum::actingAs($this->admin);
        $password = Str::password(16);
        $data = [
            'password' => $password, 'password_confirmation' => $password,
            'first_name' => 'Store', 'last_name' => 'Keeper', 'email' => 'keeper@example.test',
            'employee_id' => 'SK-1', 'role' => UserRoleEnum::STORE_KEEPER, 'status' => UserStatusEnum::ACTIVE,
        ];
        $this->postJson('/api/v1/users', $data)->assertUnprocessable()->assertJsonValidationErrors('site_ids')
            ->assertJsonMissingValidationErrors(['department_ids', 'role']);
        $this->postJson('/api/v1/users', $data + ['site_ids' => [$this->site->id]])->assertSuccessful();

        $user = User::query()->where('email', 'keeper@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole(UserRoleEnum::STORE_KEEPER));
        $this->assertTrue($user->hasAccessToSite($this->site->id));
        $this->putJson("/api/v1/users/{$user->id}", ['role' => UserRoleEnum::STORE_KEEPER, 'site_ids' => []])
            ->assertUnprocessable()->assertJsonValidationErrors('site_ids');
    }

    public function test_the_migration_makes_the_role_on_a_database_that_has_its_roles(): void
    {
        $migration = require database_path('migrations/2026_12_26_110000_add_store_keeper_role_and_warehouse_permissions.php');
        $names = [PermissionEnum::WAREHOUSE_VIEW, PermissionEnum::WAREHOUSE_MOVE, PermissionEnum::WAREHOUSE_COUNT];
        $of = fn (string $role) => Role::findByName($role, 'web')->permissions()->whereIn('name', $names)->pluck('name')->all();
        Role::findByName(UserRoleEnum::ADMIN, 'web')->givePermissionTo(PermissionEnum::SPARE_PARTS_MANAGE);

        $migration->down();
        $this->assertFalse(Role::query()->where('name', UserRoleEnum::STORE_KEEPER)->exists());
        $this->assertSame([], $of(UserRoleEnum::SUPER_ADMIN));
        Permission::query()->whereIn('name', $names)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        for ($run = 0; $run < 2; $run++) {
            $migration->up();
            $this->assertEqualsCanonicalizing($names, $of(UserRoleEnum::SUPER_ADMIN));
            $this->assertEqualsCanonicalizing($names, $of(UserRoleEnum::ADMIN), 'could count before, so still can');
            $this->assertSame([PermissionEnum::WAREHOUSE_VIEW], $of(UserRoleEnum::SITE_MANAGER));
            $this->assertSame([], $of(UserRoleEnum::SUPERVISOR));
            $this->assertEqualsCanonicalizing(
                PermissionEnum::forStoreKeeperRole(),
                Role::findByName(UserRoleEnum::STORE_KEEPER, 'web')->permissions->pluck('name')->all(),
            );
        }

        // On a fresh install there are no roles yet: the seeder makes them all.
        Role::query()->delete();
        $migration->up();
        $this->assertSame(0, Role::query()->count());
    }
}
