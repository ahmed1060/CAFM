<?php

namespace Tests\Feature\WorkOrders;

use App\Enums\PermissionEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPartStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\SystemLog;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** A9 (CC-49): the super admin takes a trial or duplicate request out, with a reason. */
class DeleteCorrectiveRequestTest extends TestCase
{
    use RefreshDatabase;

    private WorkOrder $request;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->app['session']->flush();
        $this->app['auth']->forgetGuards();
        $this->request = WorkOrder::query()->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE)->firstOrFail();
    }

    public function test_nobody_else_deletes_one_whatever_a_role_was_given(): void
    {
        foreach (array_diff(UserRoleEnum::all(), [UserRoleEnum::SUPER_ADMIN]) as $role) {
            $user = User::factory()->create(['current_site_id' => $this->request->site_id]);
            $user->assignRole($role);
            $user->givePermissionTo(PermissionEnum::CORRECTIVE_DELETE);
            Sanctum::actingAs($user);
            $this->remove(['reason' => 'Trial'])->assertForbidden();
        }
        $this->assertNotSoftDeleted($this->request);
    }

    public function test_the_super_admin_says_why_and_the_request_leaves_the_lists(): void
    {
        $this->signIn();
        $this->remove([])->assertStatus(422)->assertJsonValidationErrors('reason');
        $this->assertNotSoftDeleted($this->request);

        $this->request->update(['created_by' => auth()->id()]);
        $total = fn () => $this->getJson('/api/v1/corrective-work-orders/stats')->assertOk()->json('data.total');
        $before = $total();
        $this->remove(['reason' => 'A duplicate'])->assertOk();

        $this->assertSoftDeleted($this->request);
        $this->getJson("/api/v1/corrective-work-orders/{$this->request->id}")->assertNotFound();
        $listed = collect($this->getJson('/api/v1/corrective-work-orders?per_page=100')->assertOk()->json('data'))->pluck('id');
        $this->assertNotContains($this->request->id, $listed);
        $this->assertSame($before - 1, $total());

        $line = $this->getJson('/api/v1/system-logs?record=WorkOrder&record_id='.$this->request->id)->assertOk()->json('data.0');
        $this->assertSame(SystemLogAction::WORK_ORDER_DELETED, $line['action']);
        $this->assertSame(['field' => 'deletion_reason', 'label' => 'Reason for deleting', 'from' => null, 'to' => 'A duplicate'], $line['changes'][0]);
        $this->assertSame($this->request->wo_number, $line['subject']['name']);

        $this->remove(['reason' => 'Again'])->assertNotFound();
        $this->assertSame(1, SystemLog::query()->where('action', SystemLogAction::WORK_ORDER_DELETED)->count());
    }

    public function test_it_is_refused_while_an_issued_part_is_out(): void
    {
        $this->signIn();
        $part = WorkOrderPart::query()->create([
            'work_order_id' => $this->request->id, 'description' => 'Bearing', 'quantity' => 1,
            'status' => WorkOrderPartStatusEnum::ISSUED, 'issued_at' => now(),
        ]);
        $this->remove(['reason' => 'Trial'])->assertStatus(422);
        $part->update(['status' => WorkOrderPartStatusEnum::USED]);
        $this->remove(['reason' => 'Trial'], 'ar')->assertStatus(422)->assertJsonFragment(['message' => __('messages.corrective.parts_still_out', [], 'ar')]);
        $this->assertNotSoftDeleted($this->request);

        // Fitted without ever leaving a store.
        $part->update(['issued_at' => null]);
        $this->remove(['reason' => 'Trial'])->assertOk();
    }

    public function test_a_ppm_order_is_not_deleted_through_this_address(): void
    {
        $this->signIn();
        $this->request->update(['work_order_type' => WorkOrderTypeEnum::PPM]);
        $this->remove(['reason' => 'Trial'])->assertNotFound();
        $this->assertNotSoftDeleted($this->request);
    }

    private function signIn(): void
    {
        Sanctum::actingAs(User::query()->where('is_system', false)->role(UserRoleEnum::SUPER_ADMIN)->firstOrFail());
    }

    private function remove(array $body, string $language = 'en')
    {
        return $this->deleteJson("/api/v1/corrective-work-orders/{$this->request->id}", $body, ['Accept-Language' => $language, 'X-Client' => 'web']);
    }
}
