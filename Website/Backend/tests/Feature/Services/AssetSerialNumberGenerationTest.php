<?php

namespace Tests\Feature\Services;

use App\Enums\AssetStatusEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Site;
use App\Services\AssetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetSerialNumberGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_serial_skips_soft_deleted_sequence(): void
    {
        $company = Company::query()->create([
            'name' => 'Tala Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Tala', 'ar' => 'Tala'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $year = date('Y');
        $taken = sprintf('UNKNOWN-TALA-%s-0001', $year);

        $deleted = Asset::query()->create([
            'serial_number' => $taken,
            'name' => ['en' => 'Old lighting', 'ar' => 'Old lighting'],
            'site_id' => $site->id,
            'status' => AssetStatusEnum::OPERATIONAL,
        ]);
        $deleted->delete();

        $asset = app(AssetService::class)->create([
            'name' => ['en' => 'Building lighting', 'ar' => 'Building lighting'],
            'site_id' => $site->id,
            'status' => AssetStatusEnum::OPERATIONAL,
            'location_details' => 'TA-BL01A',
        ], false);

        $this->assertSame(
            sprintf('UNKNOWN-TALA-%s-0002', $year),
            $asset->serial_number
        );
    }

    public function test_auto_serial_increments_for_multiple_creates_without_serial(): void
    {
        $company = Company::query()->create([
            'name' => 'Tala Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Tala', 'ar' => 'Tala'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $service = app(AssetService::class);
        $year = date('Y');

        $first = $service->create([
            'name' => ['en' => 'Asset One', 'ar' => 'Asset One'],
            'site_id' => $site->id,
            'status' => AssetStatusEnum::OPERATIONAL,
        ], false);

        $second = $service->create([
            'name' => ['en' => 'Asset Two', 'ar' => 'Asset Two'],
            'site_id' => $site->id,
            'status' => AssetStatusEnum::OPERATIONAL,
        ], false);

        $this->assertSame(sprintf('UNKNOWN-TALA-%s-0001', $year), $first->serial_number);
        $this->assertSame(sprintf('UNKNOWN-TALA-%s-0002', $year), $second->serial_number);
    }
}
