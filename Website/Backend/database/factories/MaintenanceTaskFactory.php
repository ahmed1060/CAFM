<?php

namespace Database\Factories;

use App\Models\Checklist;
use App\Models\MaintenanceTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceTask>
 */
class MaintenanceTaskFactory extends Factory
{
    protected $model = MaintenanceTask::class;

    public function definition(): array
    {
        $name = fake()->sentence(3);

        return [
            'checklist_id' => Checklist::factory(),
            'name' => ['en' => $name, 'ar' => $name],
            'required' => true,
            'order' => fake()->numberBetween(1, 50),
        ];
    }
}
