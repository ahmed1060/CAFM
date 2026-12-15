<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1-27 (DB-04): deleting a site first archives it.
 *
 * - sites.archived_at / archived_by: the site is frozen and hidden from everyone
 *   but the super admin's archive list; its status is kept for a restore.
 * - ppm_plans.paused_by_site_archive: plans the archive paused, so a restore
 *   turns back on only those.
 * - work_orders.frozen_by_site_archive: open work orders whose SLA the archive
 *   put on hold, so a restore resumes only those.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->index();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->boolean('paused_by_site_archive')->default(false);
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->boolean('frozen_by_site_archive')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn('frozen_by_site_archive');
        });

        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->dropColumn('paused_by_site_archive');
        });

        Schema::table('sites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('archived_by');
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });
    }
};
