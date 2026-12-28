<?php

namespace Tests\Feature\Database;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Models\Building;
use App\Models\Company;
use App\Models\Floor;
use App\Models\Site;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * deploy/mysql/prepare-live-upgrade.sql: the live database has no rows for the vendor's older
 * migrations and holds a few rows whose site is gone; both stop `migrate`.
 */
class PrepareLiveUpgradeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vendor files the live `migrations` table did list on 30 Nov 2026. It has a 21st row whose file
     * was never handed over (2026_05_20_080000_make_company_name_and_headquarters_translatable).
     */
    private const LISTED_ON_LIVE = 20;

    public function test_it_adds_the_names_of_the_vendors_migrations_and_no_others(): void
    {
        $all = $this->recorded();
        $listed = $this->listed();
        $this->assertCount(count(array_unique($listed)), $listed);

        // Every listed name is a real file, and with the ones the live database already lists they are
        // exactly the files that came from the vendor.
        $vendor = array_values(array_filter($all, fn (string $name) => $name < '2026_11'));
        $this->assertSame([], array_diff($listed, $vendor));
        $this->assertCount(self::LISTED_ON_LIVE, array_diff($vendor, $listed));

        DB::table('migrations')->whereIn('migration', $listed)->delete();
        $this->runScript();
        $this->assertSame($all, $this->recorded());

        // Again: nothing is added twice.
        $this->runScript();
        $this->assertSame($all, $this->recorded());
    }

    public function test_it_does_nothing_to_a_database_that_is_not_the_vendors(): void
    {
        DB::table('migrations')->delete();
        $this->runScript();
        $this->assertSame([], $this->recorded());
    }

    public function test_it_removes_only_what_belongs_to_a_site_that_is_gone(): void
    {
        $company = Company::query()->create(['name' => 'Test Co', 'type' => CompanyTypeEnum::CORPORATION]);
        [$kept, $gone] = array_map(fn (string $name) => Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]), ['Kept', 'Gone']);
        [$keptUnit, $goneUnit] = array_map(fn (Site $site) => $this->unit($site), [$kept, $gone]);

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::table('sites')->where('id', $gone->id)->delete();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->runScript();

        $this->assertSame([$keptUnit->id], DB::table('units')->pluck('id')->all());
        $this->assertSame([$keptUnit->floor_id], DB::table('floors')->pluck('id')->all());
        $this->assertSame([$keptUnit->building_id], DB::table('buildings')->pluck('id')->all());
        $this->assertDatabaseMissing('units', ['id' => $goneUnit->id]);
    }

    private function unit(Site $site): Unit
    {
        $building = Building::query()->create(['site_id' => $site->id, 'name' => ['en' => 'Building', 'ar' => 'مبنى']]);
        $floor = Floor::query()->create(['building_id' => $building->id, 'name' => ['en' => 'Floor', 'ar' => 'طابق']]);

        return Unit::query()->create([
            'site_id' => $site->id,
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'name' => ['en' => 'Unit', 'ar' => 'وحدة'],
        ]);
    }

    /** @return list<string> */
    private function recorded(): array
    {
        return DB::table('migrations')->orderBy('migration')->pluck('migration')->all();
    }

    /** @return list<string> */
    private function listed(): array
    {
        preg_match_all("/SELECT '([0-9_a-z]+)'/", $this->script(), $names);

        return $names[1];
    }

    private function script(): string
    {
        return (string) file_get_contents(base_path('../../deploy/mysql/prepare-live-upgrade.sql'));
    }

    /** One statement at a time, as the mysql client does. */
    private function runScript(): void
    {
        $sql = preg_replace('/^--.*$/m', '', $this->script());
        foreach (array_filter(array_map('trim', explode(';', (string) $sql))) as $statement) {
            str_starts_with($statement, 'SELECT') ? DB::select($statement) : DB::statement($statement);
        }
    }
}
