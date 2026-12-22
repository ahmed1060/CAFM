<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Building>
 */
class BuildingFactory extends Factory
{
    protected $model = Building::class;

    public function definition(): array
    {
        $name = 'Building '.fake()->unique()->bothify('??#');

        return [
            'site_id' => Site::factory(),
            'name' => ['en' => $name, 'ar' => $name],
        ];
    }
}
