<?php

namespace Database\Factories;

use App\Enums\FrequencyEnum;
use App\Models\AssetCategory;
use App\Models\Checklist;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Checklist>
 */
class ChecklistFactory extends Factory
{
    protected $model = Checklist::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'site_id' => Site::factory(),
            'category_id' => AssetCategory::factory(),
            'name' => ['en' => $name, 'ar' => $name],
            'frequency' => FrequencyEnum::MONTHLY,
        ];
    }
}
