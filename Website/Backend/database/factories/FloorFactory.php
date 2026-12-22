<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\Floor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Floor>
 */
class FloorFactory extends Factory
{
    protected $model = Floor::class;

    public function definition(): array
    {
        $name = 'Floor '.fake()->unique()->numberBetween(1, 99999);

        return [
            'building_id' => Building::factory(),
            'name' => ['en' => $name, 'ar' => $name],
        ];
    }
}
