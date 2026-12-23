<?php

use App\Enums\AssetDomainEnum;
use App\Enums\SiteDomainEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner decision (Dec 22): a site's domain (Facility / Industrial / Both). Existing sites are
 * Facility ("فاسيلتي") through the column default.
 *
 * A site that already holds an Industrial asset would break the new rule at once (the plant site
 * loaded for the V7 demo is one). Owner decision (Dec 22, "ممكن تعمله بوث"): those sites become
 * Both, so nothing already there is refused; an admin can narrow one to Industrial later.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->unsignedTinyInteger('site_domain')->default(SiteDomainEnum::DEFAULT)->after('site_type');
        });

        $this->markSitesThatHoldMachines();
    }

    /** Sites that already hold an Industrial asset (see the class note). */
    public function markSitesThatHoldMachines(): void
    {
        DB::table('sites')
            ->whereIn('id', DB::table('assets')
                ->where('asset_domain', AssetDomainEnum::INDUSTRIAL)
                ->whereNull('deleted_at')
                ->select('site_id'))
            ->update(['site_domain' => SiteDomainEnum::BOTH]);
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn('site_domain');
        });
    }
};
