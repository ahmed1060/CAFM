<?php

namespace Database\Factories;

use App\Enums\CompanyTypeEnum;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'type' => CompanyTypeEnum::CORPORATION,
            'two_factor_required' => false,
        ];
    }
}
