<?php

namespace Tests\Feature\Incidents;

use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\UserRoleEnum;
use App\Models\Incident;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

/**
 * P1-36 (TEST-04): an incident from report to deletion through the API: created on the
 * admin's site as Reported, moved through investigation, counted, exported and removed by a super admin.
 */
class IncidentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->site = Site::factory()->create();
        $admin = User::factory()->create(['current_site_id' => $this->site->id]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        $admin->assignedSites()->syncWithoutDetaching([$this->site->id => ['is_primary' => true, 'joined_at' => now()]]);
        Sanctum::actingAs($admin);
    }

    public function test_an_incident_is_reported_investigated_resolved_counted_exported_and_deleted(): void
    {
        $id = $this->postJson('/api/v1/incidents', [
            'title' => 'Water on the lobby floor',
            'type' => 'Slip',
            'classification' => IncidentClassificationEnum::PERSONNEL,
            'severity' => IncidentSeverityEnum::CRITICAL,
        ])->assertCreated()
            ->assertJsonPath('data.status', IncidentStatusEnum::REPORTED)
            ->json('data.id');

        $incident = Incident::query()->findOrFail($id);
        $this->assertSame($this->site->id, (int) $incident->site_id);
        $this->assertNotEmpty($incident->incident_number);

        $this->putJson("/api/v1/incidents/{$id}", ['status' => IncidentStatusEnum::INVESTIGATING])->assertOk();
        $this->getJson('/api/v1/incidents/stats')->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('critical', 1)
            ->assertJsonPath('investigating', 1)
            ->assertJsonPath('resolved', 0);

        $this->putJson("/api/v1/incidents/{$id}", ['status' => IncidentStatusEnum::RESOLVED])->assertOk();
        $this->getJson('/api/v1/incidents/stats')->assertOk()
            ->assertJsonPath('investigating', 0)
            ->assertJsonPath('resolved', 1);

        $export = $this->get('/api/v1/incidents/export')->assertOk();
        $this->assertInstanceOf(BinaryFileResponse::class, $export->baseResponse);
        $this->assertStringContainsString('.xlsx', (string) $export->headers->get('content-disposition'));

        // Deleting is kept for the super admin; a company admin is refused.
        $this->deleteJson("/api/v1/incidents/{$id}")->assertForbidden();
        $superAdmin = User::factory()->create(['current_site_id' => $this->site->id]);
        $superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($superAdmin);
        $this->deleteJson("/api/v1/incidents/{$id}")->assertOk();
        $this->getJson("/api/v1/incidents/{$id}")->assertNotFound();
        $this->getJson('/api/v1/incidents/stats')->assertJsonPath('total', 0);
    }

    public function test_an_incident_needs_a_title_type_classification_and_severity(): void
    {
        $this->postJson('/api/v1/incidents', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'type', 'classification', 'severity']);
        $this->assertSame(0, Incident::query()->count());
    }
}
