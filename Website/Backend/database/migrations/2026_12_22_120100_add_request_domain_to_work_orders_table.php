<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Owner decision #11 (Dec 22): a request's domain (AssetDomainEnum) comes from its asset, otherwise
 * from its site; on a Both site with no asset the person chooses. Null on work orders made before
 * this, which keep behaving as they did.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('request_domain')->nullable()->after('asset_id');
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn('request_domain');
        });
    }
};
