<?php

namespace Database\Factories;

use App\Enums\AssetStatusEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    protected $model = Asset::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'serial_number' => 'AST-'.fake()->unique()->numerify('######'),
            'name' => ['en' => $name, 'ar' => $name],
            'category_id' => AssetCategory::factory(),
            'site_id' => Site::factory(),
            'status' => AssetStatusEnum::OPERATIONAL,
        ];
    }
}
