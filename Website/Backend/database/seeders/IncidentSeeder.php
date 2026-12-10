<?php

namespace Database\Seeders;

use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Models\Incident;
use App\Models\User;

class IncidentSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $user = User::first();

        if (! $user) {
            $this->command->warn('No users found. Please run UserSeeder first.');

            return;
        }

        // Simple manual numbering to not depend on service logic here
        $year = date('Y');

        Incident::create([
            'incident_number' => "INC-{$year}-001",
            'title' => 'Minor slip in lobby',
            'type' => 'Slip',
            'classification' => IncidentClassificationEnum::PERSONNEL,
            'severity' => IncidentSeverityEnum::MINOR,
            'status' => IncidentStatusEnum::REPORTED,
            'reported_by_id' => $user->id,
            'description' => 'Employee slipped near wet floor sign, no injury reported.',
            'occurred_at' => now()->subDay(),
        ]);

        Incident::create([
            'incident_number' => "INC-{$year}-002",
            'title' => 'Generator oil leak in basement',
            'type' => 'Leak',
            'classification' => IncidentClassificationEnum::EQUIPMENT_ASSET,
            'severity' => IncidentSeverityEnum::MODERATE,
            'status' => IncidentStatusEnum::INVESTIGATING,
            'reported_by_id' => $user->id,
            'description' => 'Oil puddle observed under backup generator.',
            'occurred_at' => now()->subHours(3),
        ]);

        Incident::create([
            'incident_number' => "INC-{$year}-003",
            'title' => 'Fire alarm false activation',
            'type' => 'Alarm',
            'classification' => IncidentClassificationEnum::PROCESS_DEVIATION,
            'severity' => IncidentSeverityEnum::SERIOUS,
            'status' => IncidentStatusEnum::RESOLVED,
            'reported_by_id' => $user->id,
            'description' => 'Fire alarm triggered due to smoke from kitchen.',
            'occurred_at' => now()->subHours(6),
        ]);

        Incident::create([
            'incident_number' => "INC-{$year}-004",
            'title' => 'Near miss at loading bay',
            'type' => 'Near Miss',
            'classification' => IncidentClassificationEnum::NEAR_MISS,
            'severity' => IncidentSeverityEnum::MINOR,
            'status' => IncidentStatusEnum::CLOSED,
            'reported_by_id' => $user->id,
            'description' => 'Forklift reversed without horn; no contact occurred.',
            'occurred_at' => now()->subDays(2),
        ]);

        $this->command->info('Sample incidents created successfully!');
    }
}
