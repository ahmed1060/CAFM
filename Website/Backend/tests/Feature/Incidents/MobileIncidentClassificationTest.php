<?php

namespace Tests\Feature\Incidents;

use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\UserRoleEnum;
use App\Models\Incident;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The mobile app sends an incident's type as its English label (P1-20). "Process Deviation"
 * and "Security" were saved as Personnel because the server had no keyword for them.
 */
class MobileIncidentClassificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $site = Site::factory()->create();
        $supervisor = User::factory()->create(['current_site_id' => $site->id]);
        $supervisor->assignRole(UserRoleEnum::SUPERVISOR);
        $supervisor->assignedSites()->syncWithoutDetaching([$site->id => ['is_primary' => true, 'joined_at' => now()]]);
        Sanctum::actingAs($supervisor);
    }

    /** @return array<string, array{string, int}> */
    public static function appLabels(): array
    {
        // The labels of the app's IncidentClassificationEnum (lib/core/utils/enums.dart).
        return [
            'Personnel' => ['Personnel', IncidentClassificationEnum::PERSONNEL],
            'Equipment Asset' => ['Equipment Asset', IncidentClassificationEnum::EQUIPMENT_ASSET],
            'Environment' => ['Environment', IncidentClassificationEnum::ENVIRONMENT],
            'Process Deviation' => ['Process Deviation', IncidentClassificationEnum::PROCESS_DEVIATION],
            'Property Damage' => ['Property Damage', IncidentClassificationEnum::PROPERTY_DAMAGE],
            'Security' => ['Security', IncidentClassificationEnum::SECURITY],
            'Near Miss' => ['Near Miss', IncidentClassificationEnum::NEAR_MISS],
            'old build sends the number' => ['6', IncidentClassificationEnum::SECURITY],
            'older wording' => ['Safety Incident', IncidentClassificationEnum::PERSONNEL],
            'unknown wording' => ['Something else', IncidentClassificationEnum::PERSONNEL],
        ];
    }

    #[DataProvider('appLabels')]
    public function test_the_mobile_label_sets_the_classification(string $label, int $expected): void
    {
        $id = $this->postJson('/api/v1/mobile/incidents', [
            'incident_type' => $label,
            'severity' => IncidentSeverityEnum::CRITICAL,
            'description' => 'Reported from the app',
            'location' => 'Lobby',
        ])->assertCreated()->json('data.id');

        $this->assertSame($expected, (int) Incident::query()->findOrFail($id)->classification);
    }

    public function test_the_web_form_keeps_the_classification_it_sends(): void
    {
        foreach ([IncidentClassificationEnum::PROCESS_DEVIATION, IncidentClassificationEnum::SECURITY] as $classification) {
            $id = $this->postJson('/api/v1/incidents', [
                'title' => 'Reported from the web',
                'type' => 'Other',
                'classification' => $classification,
                'severity' => IncidentSeverityEnum::CRITICAL,
            ])->assertCreated()->json('data.id');

            $this->assertSame($classification, (int) Incident::query()->findOrFail($id)->classification);
        }
    }
}
