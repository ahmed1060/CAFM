<?php

namespace Tests\Feature\WorkOrders;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Events\WorkOrderChanged;
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\MaintenanceDepartment;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\Factory as BroadcastFactory;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

/**
 * PERF-FE-06: work order changes reach, over Reverb, exactly the users who can see the work
 * order (the P1-32 rule), so the web refreshes its lists and pages without polling.
 */
class WorkOrderLiveUpdatesTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private Site $otherSite;

    private Department $maintenance;

    private Department $cleaning;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Gardenia', 'ar' => 'جاردينيا'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $this->otherSite = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Les Rois', 'ar' => 'لي روا'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $this->maintenance = Department::query()->findOrFail(MaintenanceDepartment::id($company->id));
        $this->cleaning = Department::query()->create([
            'name' => ['en' => 'Cleaning', 'ar' => 'نظافة'],
            'code' => 'CLN',
            'active' => true,
            'company_id' => $company->id,
        ]);
    }

    public function test_creating_changing_and_deleting_a_work_order_is_announced(): void
    {
        Event::fake([WorkOrderChanged::class]);

        $order = $this->order();
        $order->update(['status' => WorkOrderStatusEnum::ASSIGNED]);
        $order->delete();

        Event::assertDispatched(WorkOrderChanged::class, fn (WorkOrderChanged $event) => $event->change === WorkOrderChanged::CREATED
            && $event->workOrderId === $order->id);
        Event::assertDispatched(WorkOrderChanged::class, fn (WorkOrderChanged $event) => $event->change === WorkOrderChanged::UPDATED
            && $event->status === WorkOrderStatusEnum::ASSIGNED);
        Event::assertDispatched(WorkOrderChanged::class, fn (WorkOrderChanged $event) => $event->change === WorkOrderChanged::DELETED
            && $event->workOrderId === $order->id);
        Event::assertDispatchedTimes(WorkOrderChanged::class, 3);
    }

    public function test_bookkeeping_changes_alone_are_not_announced(): void
    {
        $order = $this->order();
        Event::fake([WorkOrderChanged::class]);

        $order->update(['sla_response_breach_notified_at' => now()]);
        $order->touch();

        Event::assertNotDispatched(WorkOrderChanged::class);
    }

    public function test_it_goes_to_the_users_who_can_see_the_work_order_and_no_one_else(): void
    {
        $superAdmin = $this->user(UserRoleEnum::SUPER_ADMIN, null, []);
        $siteManager = $this->user(UserRoleEnum::SITE_MANAGER, $this->site, []);
        $technician = $this->user(UserRoleEnum::TECHNICIAN, $this->site, []);
        $maintenanceSupervisor = $this->user(UserRoleEnum::SUPERVISOR, $this->site, [$this->maintenance]);
        $cleaningSupervisor = $this->user(UserRoleEnum::SUPERVISOR, $this->site, [$this->cleaning]);
        $maintenanceAdmin = $this->user(UserRoleEnum::ADMIN, $this->site, [$this->maintenance]);
        $otherSiteManager = $this->user(UserRoleEnum::SITE_MANAGER, $this->otherSite, []);

        $event = WorkOrderChanged::fromModel($this->order(), WorkOrderChanged::UPDATED);

        $this->assertEqualsCanonicalizing(
            [$superAdmin->id, $siteManager->id, $technician->id, $maintenanceSupervisor->id, $maintenanceAdmin->id],
            $this->listeners($event),
        );
        $this->assertNotContains($cleaningSupervisor->id, $this->listeners($event));
        $this->assertNotContains($otherSiteManager->id, $this->listeners($event));
    }

    public function test_when_the_department_changes_the_old_department_hears_it_too(): void
    {
        $maintenanceSupervisor = $this->user(UserRoleEnum::SUPERVISOR, $this->site, [$this->maintenance]);
        $cleaningSupervisor = $this->user(UserRoleEnum::SUPERVISOR, $this->site, [$this->cleaning]);
        $order = $this->order();
        Event::fake([WorkOrderChanged::class]);

        $order->update(['department_id' => $this->cleaning->id]);

        Event::assertDispatched(WorkOrderChanged::class, function (WorkOrderChanged $event) use ($maintenanceSupervisor, $cleaningSupervisor): bool {
            $listeners = $this->listeners($event);

            return in_array($maintenanceSupervisor->id, $listeners, true)
                && in_array($cleaningSupervisor->id, $listeners, true);
        });
    }

    public function test_the_payload_names_the_work_order_and_its_new_state_only(): void
    {
        $order = $this->order();
        $event = WorkOrderChanged::fromModel($order, WorkOrderChanged::UPDATED);

        $this->assertInstanceOf(ShouldBroadcast::class, $event);
        $this->assertNotInstanceOf(ShouldBroadcastNow::class, $event, 'Sent from the queue, not during the request.');
        $this->assertTrue($event->afterCommit);
        $this->assertSame('WorkOrderChanged', $event->broadcastAs());
        $this->assertSame([
            'work_order' => [
                'id' => $order->id,
                'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
                'status' => WorkOrderStatusEnum::SUBMITTED,
                'change' => WorkOrderChanged::UPDATED,
            ],
        ], $event->broadcastWith());
    }

    public function test_the_work_order_change_goes_through_when_broadcasting_fails(): void
    {
        $this->app->instance(BroadcastFactory::class, new class () implements BroadcastFactory {
            public function connection($name = null)
            {
                throw new RuntimeException('Reverb is down');
            }

            public function event($event = null)
            {
                throw new RuntimeException('Reverb is down');
            }
        });

        $order = $this->order();
        $order->update(['status' => WorkOrderStatusEnum::ASSIGNED]);

        $this->assertSame(WorkOrderStatusEnum::ASSIGNED, (int) $order->fresh()->status);
    }

    private function order(): WorkOrder
    {
        return WorkOrder::factory()->create([
            'site_id' => $this->site->id,
            'department_id' => $this->maintenance->id,
        ]);
    }

    /**
     * @param  list<Department>  $departments
     */
    private function user(string $role, ?Site $site, array $departments): User
    {
        $user = User::factory()->create([
            'current_site_id' => $site?->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole($role);
        if ($site !== null) {
            $user->assignedSites()->syncWithoutDetaching([
                $site->id => ['is_primary' => true, 'joined_at' => now()],
            ]);
        }
        $user->assignedDepartments()->syncWithoutDetaching(array_map(fn (Department $department) => $department->id, $departments));

        return $user;
    }

    /**
     * @return list<int>
     */
    private function listeners(WorkOrderChanged $event): array
    {
        return array_map(
            fn (PrivateChannel $channel): int => (int) str_replace('private-App.Models.User.', '', $channel->name),
            $event->broadcastOn(),
        );
    }
}
