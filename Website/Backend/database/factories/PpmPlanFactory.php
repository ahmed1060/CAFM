<?php

namespace Database\Factories;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Models\PpmPlan;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PpmPlan>
 */
class PpmPlanFactory extends Factory
{
    protected $model = PpmPlan::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'plan_number' => 'PPM-'.fake()->unique()->numerify('######'),
            'name' => ['en' => $name, 'ar' => $name],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'next_due' => now()->toDateString(),
            'site_id' => Site::factory(),
        ];
    }
}
