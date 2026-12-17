<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'company_id' => Company::factory(),
            'code' => 'D'.fake()->unique()->numberBetween(1000, 999999),
            'name' => ['en' => $name, 'ar' => $name],
            'active' => true,
        ];
    }
}
