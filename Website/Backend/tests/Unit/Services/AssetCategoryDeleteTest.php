<?php

namespace Tests\Unit\Services;

use App\Enums\AssetCategoryLevelEnum;
use App\Models\AssetCategory;
use App\Services\AssetCategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetCategoryDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_category_soft_deletes_subcategories_and_types(): void
    {
        $category = AssetCategory::create([
            'name' => ['en' => 'Building', 'ar' => 'مبنى'],
            'level' => AssetCategoryLevelEnum::CATEGORY,
        ]);

        $subCategory = AssetCategory::create([
            'parent_id' => $category->id,
            'name' => ['en' => 'Elevator', 'ar' => 'مصعد'],
            'level' => AssetCategoryLevelEnum::SUB_CATEGORY,
        ]);

        $type = AssetCategory::create([
            'parent_id' => $subCategory->id,
            'name' => ['en' => 'Passenger Elevators', 'ar' => 'مصاعد ركاب'],
            'level' => AssetCategoryLevelEnum::TYPE,
        ]);

        $other = AssetCategory::create([
            'name' => ['en' => 'External', 'ar' => 'خارجي'],
            'level' => AssetCategoryLevelEnum::CATEGORY,
        ]);

        app(AssetCategoryService::class)->delete($category);

        $this->assertSoftDeleted('asset_categories', ['id' => $category->id]);
        $this->assertSoftDeleted('asset_categories', ['id' => $subCategory->id]);
        $this->assertSoftDeleted('asset_categories', ['id' => $type->id]);
        $this->assertNull($other->fresh()->deleted_at);
    }
}
