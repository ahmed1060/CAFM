<?php

namespace Tests\Feature\Tenancy;

use App\Enums\AssetCategoryLevelEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\SafetyCategoryEnum;
use App\Enums\UserRoleEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Building;
use App\Models\Department;
use App\Models\Floor;
use App\Models\Incident;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkPermit;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * P1-36 (TEST-03): a company admin can read, change and delete their own company's records,
 * and gets nothing back for another company's, route by route.
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Site $ownSite;

    private Site $otherSite;

    private User $admin;

    private Department $ownDepartment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->ownSite = Site::factory()->create();
        $this->otherSite = Site::factory()->create();
        $this->ownDepartment = Department::factory()->create(['company_id' => $this->ownSite->company_id]);

        $this->admin = User::factory()->create(['current_site_id' => $this->ownSite->id]);
        $this->admin->assignRole(UserRoleEnum::ADMIN);
        $this->admin->assignedSites()->syncWithoutDetaching([$this->ownSite->id => ['is_primary' => true, 'joined_at' => now()]]);
        $this->admin->assignedDepartments()->sync([$this->ownDepartment->id]);
        // Every permission, so a refusal below can only come from the company check, not a missing permission.
        $this->admin->givePermissionTo(Permission::query()->where('guard_name', 'web')->get());
        Sanctum::actingAs($this->admin);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function resources(): array
    {
        return [
            'corrective work order' => ['corrective-work-orders'],
            'asset' => ['assets'],
            'ppm plan' => ['ppm-plans'],
            'building' => ['buildings'],
            'floor' => ['floors'],
            'unit' => ['units'],
            'incident' => ['incidents'],
            'work permit' => ['work-permits'],
        ];
    }

    #[DataProvider('resources')]
    public function test_own_company_record_can_be_read_changed_and_deleted(string $route): void
    {
        $own = $this->record($route, $this->ownSite);

        $this->getJson("/api/v1/{$route}/{$own->getKey()}")->assertOk()->assertJsonPath('data.id', $own->getKey());
        $this->putJson("/api/v1/{$route}/{$own->getKey()}", $this->updatePayload($route))->assertOk();
        // A9 (CC-49): a corrective request is deleted by the super admin only.
        $this->deleteJson("/api/v1/{$route}/{$own->getKey()}")->assertStatus($route === 'corrective-work-orders' ? 403 : 200);
    }

    #[DataProvider('resources')]
    public function test_another_companys_record_cannot_be_read_changed_or_deleted(string $route): void
    {
        $other = $this->record($route, $this->otherSite);
        $before = $other->fresh()->getAttributes();

        $this->assertHidden($this->getJson("/api/v1/{$route}/{$other->getKey()}"));
        $this->assertHidden($this->putJson("/api/v1/{$route}/{$other->getKey()}", $this->updatePayload($route)));
        $this->assertHidden($this->deleteJson("/api/v1/{$route}/{$other->getKey()}"));

        $after = $other::withTrashed()->find($other->getKey());
        $this->assertNotNull($after, 'the record was removed');
        $this->assertNull($after->deleted_at ?? null, 'the record was soft-deleted');
        $this->assertSame($before['updated_at'], $after->getAttributes()['updated_at'], 'the record was changed');
    }

    #[DataProvider('resources')]
    public function test_another_companys_record_is_not_in_the_list(string $route): void
    {
        $own = $this->record($route, $this->ownSite);
        $other = $this->record($route, $this->otherSite);

        $ids = collect($this->getJson("/api/v1/{$route}?page=1&per_page=100")->assertOk()->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($own->getKey()));
        $this->assertFalse($ids->contains($other->getKey()));
    }

    private function assertHidden(\Illuminate\Testing\TestResponse $response): void
    {
        $this->assertContains($response->status(), [403, 404], 'Got '.$response->status().': '.Str::limit($response->getContent(), 300));
    }

    private function record(string $route, Site $site): Model
    {
        $own = $site->is($this->ownSite);

        return match ($route) {
            'corrective-work-orders' => WorkOrder::factory()->create([
                'site_id' => $site->id,
                'department_id' => $own ? $this->ownDepartment->id : Department::factory()->create(['company_id' => $site->company_id])->id,
            ]),
            'assets' => Asset::factory()->create([
                'site_id' => $site->id,
                'category_id' => AssetCategory::factory()->create(['level' => AssetCategoryLevelEnum::CATEGORY])->id,
            ]),
            'ppm-plans' => PpmPlan::factory()->create([
                'site_id' => $site->id,
                'department_id' => $own ? $this->ownDepartment->id : Department::factory()->create(['company_id' => $site->company_id])->id,
            ]),
            'buildings' => Building::factory()->create(['site_id' => $site->id]),
            'floors' => Floor::factory()->for(Building::factory()->create(['site_id' => $site->id]))->create(),
            'units' => Unit::factory()->for(Floor::factory()->for(Building::factory()->create(['site_id' => $site->id])))->create(),
            'incidents' => Incident::query()->create([
                'site_id' => $site->id,
                'title' => 'Slip near the gate',
                'type' => 'Slip',
                'classification' => IncidentClassificationEnum::PERSONNEL,
                'severity' => IncidentSeverityEnum::MINOR,
                'incident_number' => 'INC-'.Str::upper(Str::random(8)),
                'status' => IncidentStatusEnum::REPORTED,
            ]),
            'work-permits' => WorkPermit::query()->create([
                'site_id' => $site->id,
                'asset_category_id' => AssetCategory::factory()->create(['level' => AssetCategoryLevelEnum::CATEGORY])->id,
                'checklist_number' => 'WP-'.Str::upper(Str::random(8)),
                'name' => 'Roof work',
                'category' => SafetyCategoryEnum::all()[0],
            ]),
        };
    }

    /**
     * A change that an own record accepts (checked above), so a refusal can only come from the company check.
     *
     * @return array<string, mixed>
     */
    private function updatePayload(string $route): array
    {
        return match ($route) {
            'corrective-work-orders' => ['description' => 'Changed from another company'],
            'work-permits' => ['name' => 'Changed from another company'],
            'incidents' => ['title' => 'Changed from another company'],
            default => ['name' => ['en' => 'Changed', 'ar' => 'Changed']],
        };
    }
}
