<?php

namespace Tests\Feature\Industrial;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\UserRoleEnum;
use App\Models\PpmPlan;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * V7 / CAFM Industrial, S5: the line dashboard and readings round read one endpoint.
 */
class LineStatusTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Carbon::setTestNow('2026-12-13 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_line_shows_its_machines_in_order_with_counter_and_most_urgent_ppm(): void
    {
        $site = $this->makeSite();
        $line = $this->makeLine($site);
        $second = $this->makeMachine($site, $line);
        $second->update(['line_position' => 2]);
        $first = $this->makeMachine($site, $line);
        $first->update(['line_position' => 1]);
        $plan = PpmPlan::query()->create([
            'plan_number' => 'T-1', 'name' => ['en' => 'P', 'ar' => 'P'], 'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE, 'site_id' => $site->id, 'hours_interval' => 100,
        ]);
        $plan->assets()->attach([$first->id]);
        $plan->checklists()->attach($this->makeChecklist($site, $first)->id); // owner decision Dec 22
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $this->postJson("/api/v1/assets/{$first->id}/meter-readings", ['reading' => 1000, 'read_at' => '2026-12-03 10:00:00'])->assertCreated();
        $this->postJson("/api/v1/assets/{$first->id}/meter-readings", ['reading' => 1095])->assertCreated();

        $res = $this->getJson("/api/v1/production-lines/{$line->id}/status")->assertOk();
        $this->assertSame([$first->id, $second->id], collect($res->json('data.machines'))->pluck('id')->all());
        $res->assertJsonPath('data.machines.0.current_hours', 1095)
            ->assertJsonPath('data.machines.0.hours_per_day', 9.5)
            ->assertJsonPath('data.machines.0.next_ppm.state', 'due_soon')
            ->assertJsonPath('data.machines.0.next_ppm.hours_left', 5)
            ->assertJsonPath('data.machines.0.next_ppm.estimated_due_date', '2026-12-14')
            ->assertJsonPath('data.machines.1.next_ppm', null)
            ->assertJsonPath('data.totals.due_soon', 1);

        $this->postJson("/api/v1/assets/{$first->id}/meter-readings", ['reading' => 1101])->assertCreated();
        $this->getJson("/api/v1/production-lines/{$line->id}/status")->assertOk()
            ->assertJsonPath('data.machines.0.next_ppm.state', 'due')
            ->assertJsonPath('data.machines.0.open_ppm', 1)
            ->assertJsonPath('data.totals.open_ppm', 1);
    }

    public function test_another_sites_line_is_refused(): void
    {
        $site = $this->makeSite('Plant A');
        $line = $this->makeLine($this->makeSite('Plant B'));
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $this->getJson("/api/v1/production-lines/{$line->id}/status")->assertForbidden();
    }
}
