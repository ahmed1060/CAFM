<?php

namespace Tests\Feature\Industrial;

use App\Enums\ServiceTypeEnum;
use App\Enums\StockMovementTypeEnum as Type;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPartStatusEnum as S;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\AssetSparePart;
use App\Models\Site;
use App\Models\SparePart;
use App\Models\SparePartMovement;
use App\Models\SparePartStock;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Services\Industrial\SparePartCatalogService;
use App\Services\Industrial\StockService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Warehouse, part 1 (step 5.1, docs/v7/WAREHOUSE-DESIGN.md): every change of a part's stock is a
 * movement, an approval keeps parts for its work order, and an issue takes them out.
 */
class WarehouseStockTest extends TestCase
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
        $this->place = $this->place('ROLL-1');
        Sanctum::actingAs($this->admin);
    }

    /** The rule everything else rests on, checked after every test. */
    protected function tearDown(): void
    {
        $sums = SparePartMovement::query()->groupBy('spare_part_id', 'site_id')
            ->selectRaw('concat(spare_part_id, "-", site_id) as stock, sum(quantity) as total')->pluck('total', 'stock')
            ->map(fn ($v) => (float) $v)->filter()->sortKeys()->all();
        $stocks = SparePartStock::query()->get()
            ->mapWithKeys(fn ($s) => [$s->spare_part_id.'-'.$s->site_id => (float) $s->quantity_on_hand])->filter()->sortKeys()->all();
        $this->assertSame($sums, $stocks, 'The stock is always the sum of its movements.');
        parent::tearDown();
    }

    private function place(string $number, ?Asset $machine = null): AssetSparePart
    {
        return app(SparePartCatalogService::class)->addToMachine($machine ?? $this->machine, [
            'part_number' => $number, 'description' => 'Seaming roll', 'maker' => 'MakerCo',
        ], $this->admin);
    }

    private function part(): SparePart
    {
        return $this->place->sparePart;
    }

    private function onHand(): ?float
    {
        return SparePartStock::query()->where(['spare_part_id' => $this->part()->id, 'site_id' => $this->site->id])->first()?->quantity_on_hand;
    }

    private function countShelf(?float $quantity, ?string $reason = 'Counted the shelf'): TestResponse
    {
        return $this->putJson("/api/v1/parts-catalog/{$this->part()->id}/stock", [
            'site_id' => $this->site->id, 'quantity_on_hand' => $quantity, 'reason' => $reason,
        ]);
    }

    private function workOrder(?Asset $machine = null): WorkOrder
    {
        return WorkOrder::query()->create([
            'site_id' => $this->site->id,
            'department_id' => $this->makeDepartment($this->site, 'M'.Str::random(5))->id,
            'asset_id' => ($machine ?? $this->machine)->id,
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Roll worn',
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'created_by' => $this->admin->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ]);
    }

    private function request(WorkOrder $workOrder, float $quantity, bool $used = false): TestResponse
    {
        return $this->postJson("/api/v1/work-orders/{$workOrder->id}/parts", [
            'asset_spare_part_id' => $this->place->id, 'quantity' => $quantity, 'used' => $used,
        ]);
    }

    private function approved(float $quantity, ?WorkOrder $workOrder = null): int
    {
        $id = $this->request($workOrder ?? $this->workOrder(), $quantity)->assertCreated()->json('data.id');
        $this->move($id, 'approve')->assertOk();

        return $id;
    }

    /** @param  array<string, mixed>  $data */
    private function move(int $id, string $action, array $data = []): TestResponse
    {
        return $this->postJson("/api/v1/work-order-parts/{$id}/{$action}", $data);
    }

    // ---- The shelf ----------------------------------------------------------------------------

    public function test_a_count_a_receive_and_an_issue_each_leave_a_line_in_the_history(): void
    {
        $this->countShelf(5, null)->assertOk()->assertJsonPath('data.stock.quantity_on_hand', 5);
        $this->postJson("/api/v1/parts-catalog/{$this->part()->id}/receive", [
            'site_id' => $this->site->id, 'quantity' => 2.5, 'reference' => 'PO-77',
        ])->assertOk()->assertJsonPath('data.stock.quantity_on_hand', 7.5);
        $workOrder = $this->workOrder();
        $this->move($this->approved(3, $workOrder), 'issue')->assertOk();

        $rows = $this->getJson("/api/v1/parts-catalog/{$this->part()->id}/movements?site_id={$this->site->id}")
            ->assertOk()->assertJsonPath('meta.total', 3)->json('data');

        $this->assertSame(
            [[Type::ISSUE, -3, 4.5], [Type::RECEIVE, 2.5, 7.5], [Type::COUNT, 5, 5]],
            array_map(fn ($r) => [$r['type'], $r['quantity'], $r['balance_after']], $rows)
        );
        $this->assertSame($workOrder->wo_number, $rows[0]['work_order']['wo_number']);
        $this->assertSame('PO-77', $rows[1]['reference']);
        $this->assertSame($this->admin->id, $rows[2]['created_by']['id']);
    }

    public function test_changing_a_known_number_needs_a_reason_and_the_same_number_adds_nothing(): void
    {
        $this->countShelf(5, null)->assertOk();
        $this->countShelf(4, null)->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->countShelf(5, null)->assertOk();
        $this->assertSame(1, SparePartMovement::query()->count());

        $this->countShelf(4, 'One was broken')->assertOk();
        $last = SparePartMovement::query()->latest('id')->first();
        $this->assertSame([-1.0, 4.0, 'One was broken'], [$last->quantity, $last->balance_after, $last->reason]);
    }

    public function test_a_new_minimum_or_shelf_does_not_touch_the_number_on_hand(): void
    {
        $this->countShelf(5)->assertOk();
        $this->putJson("/api/v1/parts-catalog/{$this->part()->id}/stock", [
            'site_id' => $this->site->id, 'min_stock' => 2, 'location' => 'A-12',
        ])->assertOk()->assertJsonPath('data.stock.quantity_on_hand', 5)->assertJsonPath('data.stock.min_stock', 2)
            ->assertJsonPath('data.stock.location', 'A-12');
        $this->assertSame(1, SparePartMovement::query()->count());
    }

    public function test_parts_are_received_only_after_the_first_count(): void
    {
        $url = "/api/v1/parts-catalog/{$this->part()->id}/receive";
        $this->postJson($url, ['site_id' => $this->site->id, 'quantity' => 2])->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertNull($this->onHand());
        $this->countShelf(0)->assertOk();
        $this->postJson($url, ['site_id' => $this->site->id, 'quantity' => 0])->assertUnprocessable();
        $this->postJson($url, ['site_id' => $this->site->id, 'quantity' => 2])->assertOk();
        $this->assertSame(2.0, $this->onHand());
    }

    public function test_a_movement_is_never_edited_or_deleted(): void
    {
        $this->countShelf(5)->assertOk();
        $row = SparePartMovement::query()->sole();
        foreach ([fn () => $row->update(['quantity' => 9]), fn () => $row->delete()] as $try) {
            try {
                $try();
                $this->fail('A movement was changed.');
            } catch (\LogicException) {
                $this->assertSame(5.0, SparePartMovement::query()->sole()->quantity);
            }
        }
    }

    public function test_only_who_holds_the_warehouse_permissions_sees_or_changes_the_stock_and_only_at_their_site(): void
    {
        $other = $this->makeSite('Plant B');
        $urls = fn (Site $site) => [
            fn () => $this->getJson("/api/v1/parts-catalog/{$this->part()->id}/movements?site_id={$site->id}"),
            fn () => $this->postJson("/api/v1/parts-catalog/{$this->part()->id}/receive", ['site_id' => $site->id, 'quantity' => 1]),
        ];
        foreach ($urls($other) as $call) {
            $call()->assertUnprocessable(); // the super admin reaches every site, but not with another company's part
        }
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, $this->site));
        foreach ($urls($this->site) as $call) {
            $call()->assertForbidden();
        }
        $keeper = $this->makeUser(UserRoleEnum::SUPERVISOR, $other);
        $keeper->givePermissionTo(['warehouse.view', 'warehouse.move']);
        Sanctum::actingAs($keeper);
        foreach ($urls($this->site) as $call) {
            $call()->assertForbidden();
        }
    }

    // ---- Work orders --------------------------------------------------------------------------

    public function test_an_approval_keeps_the_parts_and_rejecting_it_later_frees_them(): void
    {
        $this->countShelf(5)->assertOk();
        $id = $this->approved(3);
        $stock = fn () => $this->getJson("/api/v1/parts-catalog?site_id={$this->site->id}")->assertOk()->json('data.0.stock');
        $this->assertEquals([5, 3, 2], array_values(array_intersect_key($stock(), array_flip(['quantity_on_hand', 'reserved', 'available']))));

        $this->move($id, 'reject', ['note' => 'Not needed'])->assertOk()->assertJsonPath('data.status', S::REJECTED);
        $this->assertEquals([0, 5], [$stock()['reserved'], $stock()['available']]);
        $this->assertSame(5.0, $this->onHand());
    }

    public function test_closing_or_deleting_a_work_order_frees_what_was_kept_for_it(): void
    {
        $this->countShelf(5)->assertOk();
        [$closed, $deleted] = [$this->workOrder(), $this->workOrder()];
        $this->approved(2, $closed);
        $this->approved(1, $deleted);
        $reserved = fn () => $this->getJson("/api/v1/parts-catalog?site_id={$this->site->id}")->json('data.0.stock.reserved');
        $this->assertEquals(3, $reserved());
        $closed->update(['status' => WorkOrderStatusEnum::CLOSED]);
        $deleted->delete();
        $this->assertEquals(0, $reserved());
    }

    public function test_no_more_is_issued_than_the_stock_shows(): void
    {
        $this->countShelf(1)->assertOk();
        $id = $this->approved(2);
        $this->move($id, 'issue')->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertSame([S::APPROVED, 1.0], [(int) WorkOrderPart::query()->find($id)->status, $this->onHand()]);

        $this->countShelf(2, 'Found one more')->assertOk();
        $this->move($id, 'issue')->assertOk()->assertJsonPath('data.status', S::ISSUED);
        $this->assertSame(0.0, $this->onHand());
    }

    public function test_a_part_kept_for_one_work_order_is_not_given_to_another(): void
    {
        $this->countShelf(1)->assertOk();
        $firstOrder = $this->workOrder();
        $first = $this->approved(1, $firstOrder);
        $second = $this->approved(1);

        $this->assertStringContainsString(
            $firstOrder->wo_number,
            $this->move($second, 'issue')->assertUnprocessable()->json('errors.quantity.0')
        );
        $this->move($first, 'issue')->assertOk();
        $this->move($second, 'issue')->assertUnprocessable();
        $this->assertSame(0.0, $this->onHand());
    }

    public function test_a_request_the_shelf_cannot_serve_does_not_hold_up_a_smaller_one(): void
    {
        $this->countShelf(2)->assertOk();
        $big = $this->approved(5);
        $small = $this->approved(1);
        $this->move($big, 'issue')->assertUnprocessable();
        $this->move($small, 'issue')->assertOk();
        $this->assertSame(1.0, $this->onHand());
    }

    public function test_the_work_order_shows_whether_there_is_enough(): void
    {
        $this->countShelf(1)->assertOk();
        $workOrder = $this->workOrder();
        $this->request($workOrder, 2)->assertCreated()->assertJsonPath('data.stock.enough', false)->assertJsonPath('data.stock.available', 1);
        $this->request($workOrder, 1)->assertCreated()->assertJsonPath('data.stock.enough', true);
        $second = $this->place('NEW-1');
        $this->postJson("/api/v1/work-orders/{$workOrder->id}/parts", ['asset_spare_part_id' => $second->id, 'quantity' => 1])
            ->assertCreated()->assertJsonPath('data.stock.enough', null);

        $this->assertSame(
            [null, true, false],
            array_column(array_column($this->getJson("/api/v1/work-orders/{$workOrder->id}/parts")->assertOk()->json('data'), 'stock'), 'enough')
        );
    }

    public function test_a_part_never_counted_is_issued_without_touching_a_number(): void
    {
        $id = $this->approved(2);
        $this->move($id, 'issue')->assertOk();
        $this->move($id, 'use', ['quantity_used' => 1])->assertOk()->assertJsonPath('data.returnable', 0)->assertJsonPath('data.can.return', false);
        $this->assertNull($this->onHand());
        $this->assertSame(0, SparePartMovement::query()->count());
    }

    public function test_what_was_not_used_comes_back_once_even_after_the_work_order_closed(): void
    {
        $this->countShelf(5)->assertOk();
        $workOrder = $this->workOrder();
        $id = $this->approved(3, $workOrder);
        $this->move($id, 'issue')->assertOk();
        $this->move($id, 'use', ['quantity_used' => 1])->assertOk()->assertJsonPath('data.returnable', 2);
        $workOrder->update(['status' => WorkOrderStatusEnum::CLOSED]);

        $this->assertTrue($this->getJson("/api/v1/work-orders/{$workOrder->id}/parts")->json('data.0.can.return'));
        $this->move($id, 'return', ['quantity' => 3])->assertUnprocessable();
        $this->move($id, 'return', ['quantity' => 1])->assertOk()
            ->assertJsonPath('data.quantity_returned', 1)->assertJsonPath('data.status', S::USED)->assertJsonPath('data.can.return', false);
        $this->move($id, 'return')->assertUnprocessable();
        $this->assertSame(3.0, $this->onHand());
    }

    public function test_an_issued_part_nobody_used_comes_back_whole_and_is_cancelled(): void
    {
        $this->countShelf(5)->assertOk();
        $id = $this->approved(3);
        $this->move($id, 'return')->assertUnprocessable();
        $this->move($id, 'issue')->assertOk();
        $this->move($id, 'return')->assertOk()->assertJsonPath('data.status', S::CANCELLED)->assertJsonPath('data.quantity_returned', 3);
        $this->assertSame(5.0, $this->onHand());
    }

    public function test_a_part_fitted_without_a_request_leaves_the_stock_too_but_not_from_what_is_kept(): void
    {
        $this->countShelf(3)->assertOk();
        $this->approved(2);
        $workOrder = $this->workOrder();
        $this->request($workOrder, 2, true)->assertUnprocessable();
        $this->assertSame(0, WorkOrderPart::query()->where('work_order_id', $workOrder->id)->count(), 'A refused part leaves no record.');
        $id = $this->request($workOrder, 1, true)->assertCreated()->json('data.id');
        $this->assertSame(2.0, $this->onHand());

        // The older screens can't change or delete it behind the stock's back.
        $this->patchJson("/api/v1/spare-parts/{$id}", ['quantity' => 3])->assertUnprocessable();
        $this->deleteJson("/api/v1/spare-parts/{$id}")->assertUnprocessable();
        $this->assertSame(1.0, WorkOrderPart::query()->find($id)->quantity);
    }

    public function test_a_facility_work_order_has_no_stock(): void
    {
        $workOrder = $this->workOrder($this->makeAsset($this->site));
        $id = $this->postJson("/api/v1/work-orders/{$workOrder->id}/parts", ['description' => 'Lamp', 'quantity' => 2])
            ->assertCreated()->assertJsonPath('data.stock', null)->json('data.id');
        $this->move($id, 'approve')->assertOk()->assertJsonPath('data.can.reject', false);
        $this->move($id, 'reject', ['note' => 'Late'])->assertUnprocessable();
        $this->move($id, 'issue')->assertOk();
        $this->move($id, 'use', ['quantity_used' => 1])->assertOk()->assertJsonPath('data.can.return', false);
        $this->assertSame([0, 0], [SparePartMovement::query()->count(), SparePartStock::query()->count()]);
    }

    // ---- The screens and files from before ----------------------------------------------------

    public function test_the_machine_form_writes_a_count_with_its_reason(): void
    {
        $this->patchJson("/api/v1/asset-spare-parts/{$this->place->id}", ['quantity_on_hand' => 4, 'min_stock' => 1])->assertOk()
            ->assertJsonPath('data.stock.available', 4);
        $this->patchJson("/api/v1/asset-spare-parts/{$this->place->id}", ['quantity_on_hand' => 3, 'stock_reason' => 'One was broken'])->assertOk();
        $this->patchJson("/api/v1/asset-spare-parts/{$this->place->id}", ['note' => 'Left side'])->assertOk();
        $this->assertSame([StockService::REASON_PARTS_FORM, 'One was broken'], SparePartMovement::query()->orderBy('id')->pluck('reason')->all());
    }

    public function test_making_the_stock_unknown_again_keeps_the_sum_right(): void
    {
        $this->countShelf(4)->assertOk();
        $this->countShelf(null, 'The shelf was moved')->assertOk()->assertJsonPath('data.stock.quantity_on_hand', null);
        $this->assertNull(SparePartMovement::query()->latest('id')->first()->balance_after);
        $this->countShelf(6)->assertOk();
        $this->assertSame(6.0, $this->onHand());
    }

    public function test_the_migration_gives_every_known_stock_its_opening_line(): void
    {
        $this->countShelf(4)->assertOk();
        $unknown = $this->place('UNKNOWN-1')->sparePart;
        SparePartStock::query()->create(['spare_part_id' => $unknown->id, 'site_id' => $this->site->id, 'min_stock' => 2]);
        DB::table('spare_part_movements')->delete();

        $sql = file_get_contents(database_path('migrations/2026_12_26_100000_create_spare_part_movements_table.php'));
        preg_match("/<<<'SQL'(.*?)SQL\)/s", $sql, $insert);
        DB::statement($insert[1]);

        $row = SparePartMovement::query()->sole();
        $this->assertSame(
            [$this->part()->id, Type::COUNT, 4.0, 4.0, 'opening_balance'],
            [$row->spare_part_id, $row->type, $row->quantity, $row->balance_after, $row->reason]
        );
    }

    public function test_the_stock_row_is_locked_before_it_is_read_for_an_issue(): void
    {
        $this->countShelf(1)->assertOk();
        $id = $this->approved(1);
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });
        $this->move($id, 'issue')->assertOk();
        $stock = array_values(array_filter($queries, fn ($sql) => str_contains($sql, 'from `spare_part_stocks`')));
        $this->assertStringContainsString('for update', $stock[0]);
    }
}
