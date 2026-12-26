<?php

namespace Tests\Feature\Industrial;

use App\Enums\ServiceTypeEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPartStatusEnum as S;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Events\NotificationEvent;
use App\Models\Asset;
use App\Models\Site;
use App\Models\SparePart;
use App\Models\SparePartStock;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Services\Industrial\SparePartCatalogService;
use App\Services\Industrial\StockService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Warehouse, part 3 (step 5.1, decision Q5 of docs/v7/WAREHOUSE-DESIGN.md): which parts are on the
 * reorder list, the file of it, and the notice that is sent once.
 */
class ReorderListTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    private Site $site;

    private Asset $machine;

    private User $admin;

    private User $keeper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->site = $this->makeSite();
        $this->machine = $this->makeMachine($this->site);
        $this->admin = $this->makeUser(UserRoleEnum::SUPER_ADMIN, $this->site);
        $this->keeper = $this->makeUser(UserRoleEnum::STORE_KEEPER, $this->site);
    }

    private function part(string $number, ?float $onHand, ?float $min = null, ?Site $site = null): SparePart
    {
        $part = SparePart::query()->where('part_number', $number)->first()
            ?? app(SparePartCatalogService::class)->addToMachine($this->machine, [
                'part_number' => $number, 'description' => "Part {$number}", 'maker' => 'MakerCo',
            ], $this->admin)->sparePart;
        $siteId = ($site ?? $this->site)->id;
        $this->stock($part, $onHand, $siteId);
        SparePartStock::query()->where(['spare_part_id' => $part->id, 'site_id' => $siteId])->update(['min_stock' => $min]);

        return $part;
    }

    private function stock(SparePart $part, ?float $onHand, ?int $siteId = null): void
    {
        app(StockService::class)->count($part, $siteId ?? $this->site->id, $onHand, 'Counted', $this->admin->id);
    }

    private function approve(SparePart $part, float $quantity): WorkOrder
    {
        $workOrder = WorkOrder::query()->create([
            'site_id' => $this->site->id,
            'department_id' => $this->makeDepartment($this->site, 'M'.Str::random(5))->id,
            'asset_id' => $this->machine->id,
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Worn',
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'created_by' => $this->admin->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ]);
        WorkOrderPart::query()->create([
            'work_order_id' => $workOrder->id, 'asset_id' => $this->machine->id, 'spare_part_id' => $part->id,
            'part_number' => $part->part_number, 'description' => $part->description, 'quantity' => $quantity, 'unit' => 'pcs',
            'status' => S::APPROVED, 'requested_by' => $this->admin->id, 'requested_at' => now(), 'approved_at' => now(),
        ]);

        return $workOrder;
    }

    /** @return list<string> */
    private function listed(?Site $site = null): array
    {
        return $this->getJson('/api/v1/parts-catalog?reorder=1&site_id='.($site ?? $this->site)->id)->assertOk()->json('data.*.part_number');
    }

    /** @return Collection<int, NotificationEvent> */
    private function alert(): Collection
    {
        Event::fake([NotificationEvent::class]);
        $this->artisan('warehouse:alert-reorder')->assertSuccessful();

        return Event::dispatched(NotificationEvent::class)->map(fn (array $args) => $args[0])->values();
    }

    // ---- The list -------------------------------------------------------------------------------

    public function test_the_list_holds_what_fell_to_its_minimum_and_what_is_promised_and_not_there_emptiest_first(): void
    {
        $this->part('AT-MIN', 2, 2);
        $this->part('ABOVE', 3, 2);
        $this->part('NO-MIN', 0);
        $this->part('ZERO-MIN', 0, 0);
        $this->part('UNKNOWN', null, 5);
        $this->approve($this->part('KEPT', 5, 2), 4);   // 1 available
        $this->approve($this->part('PROMISED', 1), 3);  // 2 more than there is
        Sanctum::actingAs($this->keeper);

        $this->assertSame(['PROMISED', 'KEPT', 'AT-MIN'], $this->listed());
    }

    public function test_a_closed_or_deleted_work_order_keeps_nothing_and_another_sites_stock_is_not_mixed_in(): void
    {
        $other = $this->makeSite();
        $other->update(['company_id' => $this->site->company_id]);
        $first = $this->approve($this->part('ROLL', 5, 2), 4);
        $second = $this->approve($this->part('BELT', 5, 2), 4);
        $this->part('ROLL', 1, 2, $other);
        Sanctum::actingAs($this->admin);
        $this->assertEqualsCanonicalizing(['ROLL', 'BELT'], $this->listed());

        $first->update(['status' => WorkOrderStatusEnum::CLOSED]);
        $second->delete();

        $this->assertSame([], $this->listed());
        $this->assertSame(['ROLL'], $this->listed($other));
    }

    public function test_the_file_holds_the_list_with_the_preferred_supplier(): void
    {
        $part = $this->part('ROLL', 5, 4);
        $this->approve($part, 3);
        $this->part('FINE', 9, 1);
        Sanctum::actingAs($this->admin);
        foreach ([['First Co', false], ['Best Co', true]] as [$name, $preferred]) {
            $this->postJson("/api/v1/parts-catalog/{$part->id}/suppliers", [
                'name' => $name, 'lead_time' => "{$name} weeks", 'is_preferred' => $preferred,
            ])->assertSuccessful();
        }

        Sanctum::actingAs($this->keeper);
        $file = $this->get('/api/v1/warehouse/reorder/export?site_id='.$this->site->id)->assertOk()->baseResponse->getFile()->getPathname();
        $rows = IOFactory::load($file)->getActiveSheet()->toArray(null, false, false);

        $this->assertCount(2, $rows);
        $row = array_combine($rows[0], $rows[1]);
        $this->assertSame('ROLL', $row['Part number']);
        $this->assertEquals([5, 3, 2, 4, 2], [$row['On hand'], $row['Kept for work orders'], $row['Available'], $row['Minimum'], $row['Missing to the minimum']]);
        $this->assertSame(['Best Co', 'Best Co weeks', 'First Co'], [$row['Supplier'], $row['Lead time'], $row['Other suppliers']]);
    }

    public function test_the_list_and_the_file_are_for_the_warehouses_people_at_their_site(): void
    {
        $url = '/api/v1/warehouse/reorder/export?site_id='.$this->site->id;
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $this->site));
        $this->getJson($url)->assertForbidden();
        $this->getJson('/api/v1/parts-catalog?reorder=1&site_id='.$this->site->id)->assertForbidden();

        Sanctum::actingAs($this->makeUser(UserRoleEnum::STORE_KEEPER, $this->makeSite()));
        $this->getJson($url)->assertForbidden();
        $this->getJson('/api/v1/parts-catalog?reorder=1&site_id='.$this->site->id)->assertForbidden();
    }

    // ---- The notice -----------------------------------------------------------------------------

    public function test_the_keeper_and_the_site_manager_are_told_once_in_one_notice(): void
    {
        $manager = $this->makeUser(UserRoleEnum::SITE_MANAGER, $this->site);
        $this->makeUser(UserRoleEnum::SUPERVISOR, $this->site);
        $this->makeUser(UserRoleEnum::STORE_KEEPER, $this->makeSite());
        $this->makeUser(UserRoleEnum::STORE_KEEPER, $this->site)->update(['status' => UserStatusEnum::INACTIVE]);
        foreach (['A-1', 'A-2', 'A-3', 'A-4'] as $i => $number) {
            $this->part($number, $i, 5);
        }
        $changed = SparePartStock::query()->pluck('updated_at', 'id');

        $events = $this->alert();

        $this->assertEqualsCanonicalizing([$this->keeper->id, $manager->id], $events->map(fn ($e) => $e->receiver->id)->all());
        $this->assertSame('4 spare parts at '.$this->site->getTranslation('name', 'en').' must be reordered: A-1, A-2, A-3 and 1 more.', $events[0]->content['en']);
        $this->assertMatchesRegularExpression('/\p{Arabic}/u', $events[0]->content['ar']);
        $this->assertSame($this->site->id, $events[0]->reference->id);
        $this->assertEquals($changed, SparePartStock::query()->pluck('updated_at', 'id'));
        $this->assertCount(0, $this->alert(), 'the next hour says nothing');
    }

    public function test_a_part_is_news_again_only_after_it_was_filled_up(): void
    {
        $part = $this->part('ROLL', 2, 2);
        $this->assertCount(1, $this->alert());

        $this->stock($part, 1);
        $this->assertCount(0, $this->alert(), 'lower still, but known');

        $this->stock($part, 9);
        $this->assertCount(0, $this->alert());
        $this->stock($part, 2);
        $this->assertCount(1, $this->alert());
    }

    public function test_a_site_with_nobody_to_tell_is_told_when_its_first_keeper_comes(): void
    {
        $this->keeper->update(['status' => UserStatusEnum::INACTIVE]);
        $this->part('ROLL', 0, 2);
        $this->assertCount(0, $this->alert());

        $this->keeper->update(['status' => UserStatusEnum::ACTIVE]);
        $this->assertCount(1, $this->alert());
    }
}
