<?php

namespace Tests\Unit\Support;

use App\Enums\AssetCategoryLevelEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Checklist;
use App\Support\AssetCategoryHierarchy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssetCategoryHierarchyTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_ids_with_descendants_includes_children_and_types(): void
    {
        $now = now();

        $categoryId = DB::table('asset_categories')->insertGetId([
            'name' => json_encode(['en' => 'HVAC'], JSON_THROW_ON_ERROR),
            'level' => AssetCategoryLevelEnum::CATEGORY,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $subCategoryId = DB::table('asset_categories')->insertGetId([
            'parent_id' => $categoryId,
            'name' => json_encode(['en' => 'Cooling'], JSON_THROW_ON_ERROR),
            'level' => AssetCategoryLevelEnum::SUB_CATEGORY,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $typeId = DB::table('asset_categories')->insertGetId([
            'parent_id' => $subCategoryId,
            'name' => json_encode(['en' => 'Split AC'], JSON_THROW_ON_ERROR),
            'level' => AssetCategoryLevelEnum::TYPE,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $ids = AssetCategoryHierarchy::categoryIdsWithDescendants($categoryId);

        $this->assertSame([$categoryId, $subCategoryId, $typeId], $ids);
    }

    public function test_checklist_applies_to_asset_for_sub_category_and_type(): void
    {
        $now = now();

        $subCategoryId = DB::table('asset_categories')->insertGetId([
            'name' => json_encode(['en' => 'Cooling'], JSON_THROW_ON_ERROR),
            'level' => AssetCategoryLevelEnum::SUB_CATEGORY,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $typeId = DB::table('asset_categories')->insertGetId([
            'parent_id' => $subCategoryId,
            'name' => json_encode(['en' => 'Split AC'], JSON_THROW_ON_ERROR),
            'level' => AssetCategoryLevelEnum::TYPE,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $otherTypeId = DB::table('asset_categories')->insertGetId([
            'name' => json_encode(['en' => 'Electrical Panel'], JSON_THROW_ON_ERROR),
            'level' => AssetCategoryLevelEnum::TYPE,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $siteId = DB::table('sites')->insertGetId([
            'company_id' => DB::table('companies')->insertGetId([
                'name' => 'Test Co',
                'type' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]),
            'name' => json_encode(['en' => 'Site'], JSON_THROW_ON_ERROR),
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $typeAsset = Asset::query()->create([
            'serial_number' => 'AST-TYPE-1',
            'name' => ['en' => 'Split Unit'],
            'category_id' => $typeId,
            'site_id' => $siteId,
            'status' => 1,
        ]);

        $otherAsset = Asset::query()->create([
            'serial_number' => 'AST-OTHER-1',
            'name' => ['en' => 'Panel'],
            'category_id' => $otherTypeId,
            'site_id' => $siteId,
            'status' => 1,
        ]);

        $subCategoryChecklist = Checklist::query()->create([
            'category_id' => $subCategoryId,
            'name' => ['en' => 'Cooling Checklist'],
            'frequency' => 3,
        ]);

        $typeChecklist = Checklist::query()->create([
            'category_id' => $typeId,
            'name' => ['en' => 'Split AC Checklist'],
            'frequency' => 3,
        ]);

        $this->assertTrue(AssetCategoryHierarchy::checklistAppliesToAsset($subCategoryChecklist, $typeAsset));
        $this->assertFalse(AssetCategoryHierarchy::checklistAppliesToAsset($subCategoryChecklist, $otherAsset));
        $this->assertTrue(AssetCategoryHierarchy::checklistAppliesToAsset($typeChecklist, $typeAsset));
        $this->assertFalse(AssetCategoryHierarchy::checklistAppliesToAsset($typeChecklist, $otherAsset));
    }

    public function test_asset_ids_for_checklists_includes_descendant_category_assets(): void
    {
        $now = now();

        $subCategoryId = DB::table('asset_categories')->insertGetId([
            'name' => json_encode(['en' => 'Cooling'], JSON_THROW_ON_ERROR),
            'level' => AssetCategoryLevelEnum::SUB_CATEGORY,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $typeId = DB::table('asset_categories')->insertGetId([
            'parent_id' => $subCategoryId,
            'name' => json_encode(['en' => 'Split AC'], JSON_THROW_ON_ERROR),
            'level' => AssetCategoryLevelEnum::TYPE,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $siteId = DB::table('sites')->insertGetId([
            'company_id' => DB::table('companies')->insertGetId([
                'name' => 'Test Co',
                'type' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]),
            'name' => json_encode(['en' => 'Site'], JSON_THROW_ON_ERROR),
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $typeAsset = Asset::query()->create([
            'serial_number' => 'AST-TYPE-2',
            'name' => ['en' => 'Split Unit'],
            'category_id' => $typeId,
            'site_id' => $siteId,
            'status' => 1,
        ]);

        $checklist = Checklist::query()->create([
            'category_id' => $subCategoryId,
            'name' => ['en' => 'Cooling Checklist'],
            'frequency' => 3,
        ]);

        $assetIds = AssetCategoryHierarchy::assetIdsForChecklists([$checklist], $siteId);

        $this->assertSame([$typeAsset->id], $assetIds);
    }
}
