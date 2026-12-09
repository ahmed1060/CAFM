<?php

namespace Tests\Feature\Industrial;

use App\Enums\UserRoleEnum;
use App\Models\ProductionLine;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * V7 / CAFM Industrial, S1: production lines of a site.
 */
class ProductionLineTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_a_supervisor_creates_a_line_on_their_site_and_sees_only_their_sites_lines(): void
    {
        $site = $this->makeSite('Plant A');
        $other = $this->makeSite('Plant B');
        $this->makeLine($other, 'X1');
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $created = $this->postJson('/api/v1/production-lines', [
            'name' => ['en' => 'Line 1', 'ar' => 'خط 1'],
            'code' => 'L1',
            'sort_order' => 1,
        ])->assertSuccessful();
        $this->assertSame($site->id, $created->json('data.site_id'));

        $list = $this->getJson('/api/v1/production-lines')->assertOk();
        $this->assertSame(['L1'], collect($list->json('data'))->pluck('code')->all());
    }

    public function test_a_code_is_unique_on_its_site(): void
    {
        $site = $this->makeSite();
        $this->makeLine($site, 'L1');
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $this->postJson('/api/v1/production-lines', [
            'name' => ['en' => 'Line 1 again', 'ar' => 'Line 1 again'],
            'code' => 'L1',
        ])->assertStatus(422)->assertJsonValidationErrors('code');
    }

    public function test_a_role_without_asset_edit_can_list_but_not_change_lines(): void
    {
        $site = $this->makeSite();
        $line = $this->makeLine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, $site));

        $this->getJson('/api/v1/production-lines')->assertOk();
        $this->postJson('/api/v1/production-lines', ['name' => ['en' => 'L', 'ar' => 'L']])->assertForbidden();
        $this->putJson('/api/v1/production-lines/'.$line->id, ['sort_order' => 3])->assertForbidden();
        $this->deleteJson('/api/v1/production-lines/'.$line->id)->assertForbidden();
    }

    public function test_another_sites_line_is_out_of_reach(): void
    {
        $site = $this->makeSite('Plant A');
        $other = $this->makeSite('Plant B');
        $otherLine = $this->makeLine($other, 'X1');
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $this->getJson('/api/v1/production-lines/'.$otherLine->id)->assertForbidden();
        $this->putJson('/api/v1/production-lines/'.$otherLine->id, ['sort_order' => 9])->assertForbidden();
        $this->assertSame(1, (int) $otherLine->fresh()->sort_order);
    }

    public function test_a_line_with_machines_cannot_be_deleted(): void
    {
        $site = $this->makeSite();
        $busy = $this->makeLine($site, 'L1');
        $empty = $this->makeLine($site, 'L2');
        $this->makeMachine($site, $busy);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $this->deleteJson('/api/v1/production-lines/'.$busy->id)
            ->assertStatus(422)->assertJsonValidationErrors('production_line');
        $this->deleteJson('/api/v1/production-lines/'.$empty->id)->assertOk();

        $this->assertNotNull(ProductionLine::query()->find($busy->id));
        $this->assertNull(ProductionLine::query()->find($empty->id));
    }
}
