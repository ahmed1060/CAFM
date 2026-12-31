<?php

namespace Tests\Feature\WorkOrders;

use App\Enums\CompanyTypeEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPartStatusEnum as S;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Events\NotificationEvent;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * One list of spare parts for corrective and PPM work orders (CC-46).
 */
class WorkOrderPartsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    /** @var array<int, Department> */
    private array $departments = [];

    /** P1-32: a work order has a department, and a supervisor sees only their own. */
    private function department(Site $site): Department
    {
        return $this->departments[$site->id] ??= $this->makeDepartment($site);
    }

    private function supervisor(Site $site): User
    {
        $user = $this->makeUser(UserRoleEnum::SUPERVISOR, $site);
        $user->assignedDepartments()->syncWithoutDetaching([$this->department($site)->id]);

        return $user;
    }

    private function workOrder(Site $site, ?Asset $machine, int $type, ?User $technician = null, array $attrs = []): WorkOrder
    {
        return WorkOrder::query()->create(array_merge([
            'site_id' => $site->id,
            'department_id' => $this->department($site)->id,
            'asset_id' => $machine?->id,
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Seaming roll worn',
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'assigned_to' => $technician?->id,
            'created_by' => User::factory()->create()->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
            'work_order_type' => $type,
        ], $attrs));
    }

    private function part(WorkOrder $workOrder, int $status, ?User $requester = null): WorkOrderPart
    {
        return WorkOrderPart::query()->create([
            'work_order_id' => $workOrder->id,
            'asset_id' => $workOrder->asset_id,
            'description' => 'Bearing 6205',
            'quantity' => 2,
            'status' => $status,
            'requested_by' => $requester?->id,
            'requested_at' => $requester ? now() : null,
        ]);
    }

    public function test_a_part_on_a_ppm_goes_from_request_to_used(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeAsset($site);
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $supervisor = $this->supervisor($site);
        $wo = $this->workOrder($site, $machine, WorkOrderTypeEnum::PPM, $tech);

        Sanctum::actingAs($tech);
        $id = $this->postJson("/api/v1/work-orders/{$wo->id}/parts", [
            'part_number' => '0-902-36-123-0',
            'description' => 'Seaming roll',
            'quantity' => 2,
            'reason' => 'Worn',
        ])->assertCreated()
            ->assertJsonPath('data.status', S::REQUESTED)
            ->assertJsonPath('data.asset_id', $machine->id)
            ->assertJsonPath('data.can.cancel', true)
            ->assertJsonPath('data.can.approve', false)
            ->json('data.id');
        $this->postJson("/api/v1/work-order-parts/{$id}/approve")->assertForbidden();

        Sanctum::actingAs($supervisor);
        $this->postJson("/api/v1/work-order-parts/{$id}/issue")->assertStatus(422);
        $this->postJson("/api/v1/work-order-parts/{$id}/approve")->assertOk()->assertJsonPath('data.status', S::APPROVED);
        $this->postJson("/api/v1/work-order-parts/{$id}/issue", ['po_number' => 'PO-77'])
            ->assertOk()->assertJsonPath('data.status', S::ISSUED)->assertJsonPath('data.po_number', 'PO-77');

        Sanctum::actingAs($tech);
        $this->postJson("/api/v1/work-order-parts/{$id}/use", ['quantity_used' => 3])->assertStatus(422);
        $this->postJson("/api/v1/work-order-parts/{$id}/use", ['quantity_used' => 1.5])
            ->assertOk()->assertJsonPath('data.status', S::USED)->assertJsonPath('data.quantity_used', 1.5);

        // A used part never goes back.
        $this->postJson("/api/v1/work-order-parts/{$id}/cancel")->assertStatus(422);
        Sanctum::actingAs($supervisor);
        $this->postJson("/api/v1/work-order-parts/{$id}/approve")->assertStatus(422);

        $part = WorkOrderPart::query()->findOrFail($id);
        $this->assertSame(
            [$tech->id, $supervisor->id, $supervisor->id, $tech->id],
            [$part->requested_by, $part->approved_by, $part->issued_by, $part->used_by]
        );
        $this->assertSame(3, DB::table('system_logs')->where('action', SystemLogAction::WORK_ORDER_PART_STATUS_CHANGED)->count());
        $this->assertSame(1, DB::table('system_logs')->where('action', SystemLogAction::WORK_ORDER_PART_ADDED)->count());
    }

    public function test_only_staff_or_the_assigned_technician_may_request_and_clients_may_not(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeAsset($site);
        $assigned = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $other = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $client = $this->makeUser(UserRoleEnum::CLIENT_USER, $site);
        $wo = $this->workOrder($site, $machine, WorkOrderTypeEnum::PPM, $assigned);
        $body = ['description' => 'Belt', 'quantity' => 1];

        Sanctum::actingAs($other);
        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", $body)->assertForbidden();
        Sanctum::actingAs($client);
        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", $body)->assertForbidden();
        Sanctum::actingAs($this->supervisor($site));
        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", $body)->assertCreated();
    }

    public function test_a_rejection_needs_a_note_and_only_the_requester_cancels_before_approval(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeAsset($site);
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $supervisor = $this->supervisor($site);
        $wo = $this->workOrder($site, $machine, WorkOrderTypeEnum::PPM, $tech);
        $a = $this->part($wo, S::REQUESTED, $tech);
        $b = $this->part($wo, S::REQUESTED, $tech);

        Sanctum::actingAs($supervisor);
        $this->postJson("/api/v1/work-order-parts/{$a->id}/reject")->assertStatus(422);
        $this->postJson("/api/v1/work-order-parts/{$a->id}/reject", ['note' => 'In stock already'])
            ->assertOk()->assertJsonPath('data.status', S::REJECTED)->assertJsonPath('data.decision_note', 'In stock already');
        $this->postJson("/api/v1/work-order-parts/{$b->id}/cancel")->assertForbidden();

        Sanctum::actingAs($tech);
        $this->postJson("/api/v1/work-order-parts/{$b->id}/cancel")->assertOk()->assertJsonPath('data.status', S::CANCELLED);
        $this->postJson("/api/v1/work-order-parts/{$a->id}/cancel")->assertStatus(422);

        // Rejected and cancelled parts don't count as parts on the order.
        $this->assertFalse(WorkOrder::query()->whereKey($wo->id)->whereHas('workOrderSpareParts')->exists());
    }

    public function test_a_part_fitted_without_a_request_is_recorded_as_used_and_shows_on_the_old_ppm_screen(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeAsset($site);
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $wo = $this->workOrder($site, $machine, WorkOrderTypeEnum::PPM, $tech);
        Sanctum::actingAs($tech);

        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", ['description' => 'O-ring', 'quantity' => 4, 'used' => true])
            ->assertCreated()->assertJsonPath('data.status', S::USED)->assertJsonPath('data.quantity_used', 4);
        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", ['description' => 'Gasket', 'quantity' => 1])->assertCreated();

        // The old PPM endpoint lists used parts only, with its old answer.
        $old = $this->getJson("/api/v1/work-orders/{$wo->id}/spare-parts")->assertSuccessful();
        $this->assertSame([['O-ring', 4]], collect($old->json('data'))->map(fn ($r) => [$r['part_name'], $r['quantity']])->all());

        // The old POST writes a used part to the new table.
        $this->postJson("/api/v1/work-orders/{$wo->id}/spare-parts", ['part_name' => 'Filter', 'quantity' => 2, 'po_number' => 'PO-1'])
            ->assertSuccessful()->assertJsonPath('data.part_name', 'Filter')->assertJsonPath('data.quantity', 2);
        $this->assertSame(S::USED, WorkOrderPart::query()->where('description', 'Filter')->value('status'));
    }

    public function test_the_old_corrective_request_endpoint_writes_a_requested_part(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeAsset($site);
        $manager = $this->makeUser(UserRoleEnum::SITE_MANAGER, $site);
        $wo = $this->workOrder($site, $machine, WorkOrderTypeEnum::CORRECTIVE);
        Sanctum::actingAs($manager);

        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/spare-parts-requests", [
            'part_name' => 'Motor 2.2 kW', 'quantity' => 1, 'reason' => 'Burnt',
        ])->assertSuccessful()->assertJsonPath('data.part_name', 'Motor 2.2 kW')->assertJsonPath('data.quantity', 1);

        $part = WorkOrderPart::query()->sole();
        $this->assertSame([S::REQUESTED, $machine->id, $manager->id], [$part->status, $part->asset_id, $part->requested_by]);

        $list = $this->getJson("/api/v1/corrective-work-orders/{$wo->id}/spare-parts-requests")->assertSuccessful();
        $this->assertSame('Motor 2.2 kW', $list->json('data.0.part_name'));
        $this->getJson("/api/v1/work-orders/{$wo->id}/parts")->assertOk()
            ->assertJsonPath('data.0.can.approve', true)->assertJsonPath('data.0.can.issue', false);
    }

    public function test_a_closed_order_is_frozen(): void
    {
        $site = $this->makeSite();
        $supervisor = $this->supervisor($site);
        $wo = $this->workOrder($site, $this->makeAsset($site), WorkOrderTypeEnum::PPM);
        $requested = $this->part($wo, S::REQUESTED, $supervisor);
        $wo->update(['status' => WorkOrderStatusEnum::CLOSED]);
        Sanctum::actingAs($supervisor);

        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", ['description' => 'Seal', 'quantity' => 1])->assertStatus(422);
        $this->postJson("/api/v1/work-order-parts/{$requested->id}/approve")->assertStatus(422);
        $this->getJson("/api/v1/work-orders/{$wo->id}/parts")->assertOk()->assertJsonPath('data.0.can.approve', false);
    }

    public function test_another_sites_order_says_nothing(): void
    {
        $site = $this->makeSite('Site A');
        $other = $this->makeSite('Site B');
        $wo = $this->workOrder($other, $this->makeAsset($other), WorkOrderTypeEnum::PPM);
        $part = $this->part($wo, S::REQUESTED);
        Sanctum::actingAs($this->supervisor($site));

        $this->getJson("/api/v1/work-orders/{$wo->id}/parts")->assertForbidden();
        $this->postJson("/api/v1/work-order-parts/{$part->id}/approve")->assertForbidden();
    }

    public function test_the_old_rows_are_copied_once_and_nothing_is_deleted(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeAsset($site);
        $user = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $wo = $this->workOrder($site, $machine, WorkOrderTypeEnum::CORRECTIVE);
        $now = now();
        DB::table('work_order_spare_parts_requests')->insert([
            ['work_order_id' => $wo->id, 'part_name' => 'Valve', 'quantity' => 3, 'reason' => 'Leak', 'requested_by' => $user->id,
                'requested_at' => $now, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null],
            ['work_order_id' => $wo->id, 'part_name' => 'Old', 'quantity' => 1, 'reason' => 'x', 'requested_by' => null,
                'requested_at' => null, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => $now],
        ]);
        DB::table('work_order_spare_parts')->insert([
            'work_order_id' => $wo->id, 'asset_id' => $machine->id, 'part_name' => 'Belt', 'quantity' => 2,
            'po_number' => 'PO-9', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $copy = require database_path('migrations/2026_12_13_110100_copy_legacy_spare_parts_to_work_order_parts.php');
        $copy->up();
        $copy->up();

        $this->assertSame(3, WorkOrderPart::withTrashed()->count());
        $this->assertSame(2, WorkOrderPart::query()->count());
        $valve = WorkOrderPart::query()->where('description', 'Valve')->sole();
        $this->assertSame([S::REQUESTED, $machine->id, 'Leak'], [$valve->status, $valve->asset_id, $valve->reason]);
        $belt = WorkOrderPart::query()->where('description', 'Belt')->sole();
        $this->assertSame([S::USED, 2.0, 'PO-9'], [$belt->status, $belt->quantity_used, $belt->po_number]);
        $this->assertSame(2, DB::table('work_order_spare_parts_requests')->count());
        $this->assertSame(1, DB::table('work_order_spare_parts')->count());
    }

    public function test_a_request_tells_the_supervisor_and_a_part_already_fitted_tells_nobody(): void
    {
        Event::fake([NotificationEvent::class]);
        $site = $this->makeSite();
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $this->supervisor($site);
        $wo = $this->workOrder($site, $this->makeAsset($site), WorkOrderTypeEnum::PPM, $tech);
        Sanctum::actingAs($tech);

        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", ['description' => 'O-ring', 'quantity' => 1, 'used' => true])->assertCreated();
        Event::assertNotDispatched(NotificationEvent::class);
        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", ['description' => 'Belt', 'quantity' => 1])->assertCreated();
        Event::assertDispatchedTimes(NotificationEvent::class, 1);
    }

    public function test_a_part_recorded_by_mistake_is_taken_off_but_a_requested_one_keeps_its_history(): void
    {
        $site = $this->makeSite();
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $wo = $this->workOrder($site, $this->makeAsset($site), WorkOrderTypeEnum::CORRECTIVE, $tech);
        Sanctum::actingAs($tech);

        $recorded = $this->postJson("/api/v1/work-orders/{$wo->id}/parts", ['description' => 'O-ring', 'quantity' => 1, 'used' => true])
            ->assertCreated()->assertJsonPath('data.can.remove', true)->json('data.id');
        $this->deleteJson("/api/v1/spare-parts/{$recorded}")->assertSuccessful();
        $this->assertSoftDeleted('work_order_parts', ['id' => $recorded]);

        $requested = $this->part($wo, S::USED, $tech);
        $this->getJson("/api/v1/work-orders/{$wo->id}/parts")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.can.remove', false);
        $this->deleteJson("/api/v1/spare-parts/{$requested->id}")->assertNotFound();
    }

    public function test_a_supervisor_of_another_department_sees_no_parts_on_either_kind(): void
    {
        $site = $this->makeSite();
        $other = $this->makeUser(UserRoleEnum::SUPERVISOR, $site);
        $other->assignedDepartments()->syncWithoutDetaching([$this->makeDepartment($site, 'Cleaning')->id]);
        Sanctum::actingAs($other);

        foreach ([WorkOrderTypeEnum::PPM, WorkOrderTypeEnum::CORRECTIVE] as $type) {
            $wo = $this->workOrder($site, $this->makeAsset($site), $type);
            $part = $this->part($wo, S::REQUESTED);
            $this->getJson("/api/v1/work-orders/{$wo->id}/parts")->assertForbidden();
            $this->postJson("/api/v1/work-order-parts/{$part->id}/approve")->assertForbidden();
        }
    }

    private int $serial = 0;

    private function makeSite(string $name = 'Site A'): Site
    {
        $company = Company::query()->create([
            'name' => $name.' Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function makeUser(string $role, Site $site): User
    {
        $user = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        return $user;
    }

    /**
     * A department the site offers (Phase 1: plans and requests carry a department).
     */
    private function makeDepartment(Site $site, string $name = 'Maintenance', int $serviceClass = ServiceClassEnum::HARD): Department
    {
        $department = Department::query()->create([
            'company_id' => $site->company_id,
            'name' => ['en' => $name, 'ar' => $name],
            'code' => strtoupper(substr($name, 0, 3)).$site->id,
            'service_class' => $serviceClass,
            'active' => true,
        ]);
        $department->sites()->syncWithoutDetaching([$site->id]);

        return $department;
    }

    /**
     * An asset written straight to the database (no API), for set-up.
     */
    private function makeAsset(Site $site, array $attrs = []): Asset
    {
        $this->serial++;

        return Asset::query()->create(array_merge([
            'serial_number' => 'T-'.$this->serial,
            'name' => ['en' => 'Asset '.$this->serial, 'ar' => 'Asset '.$this->serial],
            'site_id' => $site->id,
        ], $attrs));
    }
}
