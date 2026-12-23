<?php

namespace Tests\Feature\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\SiteDomainEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserStatusEnum;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Department;
use App\Models\ProductionLine;
use App\Models\Site;
use App\Models\User;

/**
 * Shared set-up for the V7 / CAFM Industrial tests.
 */
trait IndustrialTestHelpers
{
    private int $serial = 0;

    /** A plant: an Industrial site by default (owner decision Dec 22, site domain). */
    protected function makeSite(string $name = 'Plant A', int $domain = SiteDomainEnum::INDUSTRIAL): Site
    {
        $company = Company::query()->create([
            'name' => $name.' Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
            'site_domain' => $domain,
        ]);
    }

    protected function makeUser(string $role, Site $site): User
    {
        $user = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        return $user;
    }

    /**
     * A department the site offers (Phase 1: plans and requests carry a department). Hard by
     * default, as machine work is.
     */
    protected function makeDepartment(Site $site, string $name = 'Maintenance', int $serviceClass = ServiceClassEnum::HARD): Department
    {
        $department = Department::query()->create([
            'company_id' => $site->company_id,
            'name' => ['en' => $name, 'ar' => $name],
            'code' => strtoupper(substr($name, 0, 3)).$site->id,
            'service_class' => $serviceClass,
            'active' => true,
        ]);
        $department->sites()->syncWithoutDetaching([$site->id]);

        return $department;
    }

    protected function makeLine(Site $site, string $code = 'L1', int $order = 1): ProductionLine
    {
        return ProductionLine::query()->create([
            'site_id' => $site->id,
            'name' => ['en' => 'Line '.$code, 'ar' => 'Line '.$code],
            'code' => $code,
            'sort_order' => $order,
        ]);
    }

    /**
     * An asset written straight to the database (no API), for set-up.
     */
    protected function makeAsset(Site $site, array $attrs = []): Asset
    {
        $this->serial++;

        return Asset::query()->create(array_merge([
            'serial_number' => 'T-'.$this->serial,
            'name' => ['en' => 'Asset '.$this->serial, 'ar' => 'Asset '.$this->serial],
            'site_id' => $site->id,
        ], $attrs));
    }

    /**
     * A checklist with one step that covers $asset at $site. A plan counted per machine needs one
     * (owner decision Dec 22), and the generator makes no work order without its steps.
     */
    protected function makeChecklist(Site $site, Asset $asset, string $name = 'Machine checks'): \App\Models\Checklist
    {
        $checklist = \App\Models\Checklist::query()->create([
            'site_id' => $site->id,
            'asset_id' => $asset->id,
            'name' => ['en' => $name, 'ar' => $name],
            'frequency' => \App\Enums\FrequencyEnum::MONTHLY,
        ]);
        $checklist->sites()->syncWithoutDetaching([$site->id]);
        \App\Models\MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'name' => ['en' => 'Check the machine'],
            'required' => true,
            'order' => 1,
        ]);

        return $checklist;
    }

    protected function makeMachine(Site $site, ?ProductionLine $line = null): Asset
    {
        return $this->makeAsset($site, [
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => IndustrialLevelEnum::MACHINE,
            'production_line_id' => $line?->id,
            'line_area' => $line ? 'Can line' : null,
            'line_position' => $line ? 1 : null,
        ]);
    }

    protected function makeChild(Asset $parent, int $level): Asset
    {
        return $this->makeAsset($parent->site, [
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => $level,
            'parent_id' => $parent->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(array $extra = []): array
    {
        $this->serial++;

        return array_merge([
            'serial_number' => 'P-'.$this->serial,
            'name' => ['en' => 'Asset P'.$this->serial, 'ar' => 'Asset P'.$this->serial],
        ], $extra);
    }
}
