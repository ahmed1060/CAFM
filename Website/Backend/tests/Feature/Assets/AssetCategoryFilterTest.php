<?php

namespace Tests\Feature\Assets;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserStatusEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** An asset is saved on its type; filtering by the category or subcategory above it finds it. */
class AssetCategoryFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_level_of_the_category_filter_finds_what_is_under_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create(['name' => 'Sample Co', 'type' => CompanyTypeEnum::CORPORATION]);
        $hvac = $this->category('HVAC', 1);
        $split = $this->category('Split units', 2, $hvac);
        $wall = $this->category('Wall split', 3, $split);
        $chillers = $this->category('Chillers', 2, $hvac);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Gardenia', 'ar' => 'Gardenia'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        foreach (['On the type' => $wall, 'On the subcategory' => $chillers, 'On the category' => $hvac] as $name => $category) {
            Asset::factory()->create([
                'site_id' => $site->id,
                'category_id' => $category->id,
                'name' => ['en' => $name, 'ar' => $name],
            ]);
        }

        $user = User::factory()->create(['status' => UserStatusEnum::ACTIVE]);
        $user->assignRole('super_admin');
        Sanctum::actingAs($user, ['*']);
        $found = fn (array $filter) => collect($this->getJson('/api/v1/assets?' . http_build_query($filter))->assertOk()->json('data'))
            ->pluck('name.en')->sort()->values()->all();

        $this->assertSame(['On the category', 'On the subcategory', 'On the type'], $found(['category_id' => $hvac->id]));
        $this->assertSame(['On the type'], $found(['category_id' => $hvac->id, 'sub_category_id' => $split->id]));
        $this->assertSame(['On the subcategory'], $found(['sub_category_id' => $chillers->id]));
        $this->assertSame(['On the type'], $found(['category_id' => $hvac->id, 'sub_category_id' => $split->id, 'type_id' => $wall->id]));
        $this->assertCount(3, $found([]));
    }

    private function category(string $name, int $level, ?AssetCategory $parent = null): AssetCategory
    {
        return AssetCategory::query()->create(['name' => ['en' => $name, 'ar' => $name], 'level' => $level, 'parent_id' => $parent?->id]);
    }
}
