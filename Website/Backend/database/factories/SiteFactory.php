<?php

namespace Database\Factories;

use App\Enums\SiteStatusEnum;
use App\Models\Company;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    protected $model = Site::class;

    public function definition(): array
    {
        $name = fake()->unique()->city().' Compound';

        return [
            'company_id' => Company::factory(),
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => SiteStatusEnum::INACTIVE]);
    }
}
