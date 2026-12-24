<?php

namespace Database\Seeders;

use App\Enums\AssetCategoryLevelEnum;
use App\Models\AssetCategory;
use App\Models\Site;

class AssetCategorySeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        // Top-level categories
        $mechanical = AssetCategory::create([
            'name' => [
                'en' => 'Mechanical',
                'ar' => 'ميكانيكا',
            ],
            'level' => AssetCategoryLevelEnum::CATEGORY,
        ]);

        $plumbing = AssetCategory::create([
            'name' => [
                'en' => 'Plumbing',
                'ar' => 'سباكة',
            ],
            'level' => AssetCategoryLevelEnum::CATEGORY,
        ]);

        $fireSafety = AssetCategory::create([
            'name' => [
                'en' => 'Fire Safety',
                'ar' => 'السلامة من الحرائق',
            ],
            'level' => AssetCategoryLevelEnum::CATEGORY,
        ]);

        // Sub categories
        $pumps = AssetCategory::create([
            'parent_id' => $mechanical->id,
            'name' => [
                'en' => 'Pumps',
                'ar' => 'مضخات',
            ],
            'level' => AssetCategoryLevelEnum::SUB_CATEGORY,
        ]);

        $elevators = AssetCategory::create([
            'parent_id' => $mechanical->id,
            'name' => [
                'en' => 'Elevators',
                'ar' => 'مصاعد',
            ],
            'level' => AssetCategoryLevelEnum::SUB_CATEGORY,
        ]);

        $waterSupply = AssetCategory::create([
            'parent_id' => $plumbing->id,
            'name' => [
                'en' => 'Water Supply',
                'ar' => 'إمدادات المياه',
            ],
            'level' => AssetCategoryLevelEnum::SUB_CATEGORY,
        ]);

        $drainage = AssetCategory::create([
            'parent_id' => $plumbing->id,
            'name' => [
                'en' => 'Drainage',
                'ar' => 'الصرف',
            ],
            'level' => AssetCategoryLevelEnum::SUB_CATEGORY,
        ]);

        $extinguishers = AssetCategory::create([
            'parent_id' => $fireSafety->id,
            'name' => [
                'en' => 'Extinguishers',
                'ar' => 'طفايات حريق',
            ],
            'level' => AssetCategoryLevelEnum::SUB_CATEGORY,
        ]);

        $fireAlarms = AssetCategory::create([
            'parent_id' => $fireSafety->id,
            'name' => [
                'en' => 'Fire Alarms',
                'ar' => 'إنذار حريق',
            ],
            'level' => AssetCategoryLevelEnum::SUB_CATEGORY,
        ]);

        // Types (leaf nodes)
        AssetCategory::create([
            'parent_id' => $pumps->id,
            'name' => [
                'en' => 'Booster Pumps',
                'ar' => 'مضخات تعزيز',
            ],
            'level' => AssetCategoryLevelEnum::TYPE,
        ]);

        AssetCategory::create([
            'parent_id' => $elevators->id,
            'name' => [
                'en' => 'Passenger Elevators',
                'ar' => 'مصاعد ركاب',
            ],
            'level' => AssetCategoryLevelEnum::TYPE,
        ]);

        AssetCategory::create([
            'parent_id' => $waterSupply->id,
            'name' => [
                'en' => 'Water Heaters',
                'ar' => 'سخانات مياه',
            ],
            'level' => AssetCategoryLevelEnum::TYPE,
        ]);

        AssetCategory::create([
            'parent_id' => $drainage->id,
            'name' => [
                'en' => 'Sump Pumps',
                'ar' => 'مضخات غاطسة',
            ],
            'level' => AssetCategoryLevelEnum::TYPE,
        ]);

        AssetCategory::create([
            'parent_id' => $extinguishers->id,
            'name' => [
                'en' => 'CO2 Extinguishers',
                'ar' => 'طفايات ثاني أكسيد الكربون',
            ],
            'level' => AssetCategoryLevelEnum::TYPE,
        ]);

        AssetCategory::create([
            'parent_id' => $fireAlarms->id,
            'name' => [
                'en' => 'Smoke Detectors',
                'ar' => 'كواشف دخان',
            ],
            'level' => AssetCategoryLevelEnum::TYPE,
        ]);

        // CC-27 (D19): a site only offers the categories chosen for it, so the demo sites get them all.
        $categoryIds = AssetCategory::query()->pluck('id')->all();
        Site::query()->get()->each(fn (Site $site) => $site->assetCategories()->syncWithoutDetaching($categoryIds));

        $this->command->info('Sample asset categories created successfully!');
    }
}
