<?php

namespace Database\Factories;

use App\Models\Floor;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    protected $model = Unit::class;

    public function definition(): array
    {
        $name = 'Unit '.fake()->unique()->numberBetween(1, 99999);

        return [
            'floor_id' => Floor::factory(),
            'building_id' => fn (array $attributes) => Floor::query()->findOrFail($attributes['floor_id'])->building_id,
            'site_id' => fn (array $attributes) => Floor::query()->findOrFail($attributes['floor_id'])->building->site_id,
            'name' => ['en' => $name, 'ar' => $name],
        ];
    }
}
