<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P1-31 (WO-01, CLS-03, decisions D1, D1a, D1b): "Work Order Type" becomes Department.
 *
 * - departments get a code (unique per company) and a Soft/Hard class (ServiceClassEnum)
 * - department_categories replace the fixed Maintenance categories
 * - department_site lists the departments each site offers
 * - work orders get department_category_id; service_type is kept for history only
 * - site SLAs are keyed by site + department + priority; service_type is kept for history only
 * - work_order_department_mismatches holds the one-off report of old type vs department
 *
 * The data moves in 2026_12_17_110100_move_service_types_to_departments.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->string('code', 50)->nullable()->after('company_id');
            $table->unsignedTinyInteger('service_class')->nullable()->after('code');
            $table->unique(['company_id', 'code']);
        });

        Schema::create('department_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->json('name');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['department_id', 'active']);
        });

        Schema::create('department_site', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['site_id', 'department_id']);
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->foreignId('department_category_id')->nullable()->after('department_id')
                ->constrained('department_categories')->nullOnDelete();
            $table->unsignedTinyInteger('service_type')->nullable()->change();
        });

        Schema::table('site_service_slas', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('site_id')
                ->constrained('departments')->cascadeOnDelete();
        });
        // The new unique index comes first: site_id's foreign key needs an index that starts with it.
        Schema::table('site_service_slas', function (Blueprint $table) {
            $table->unique(['site_id', 'department_id', 'priority'], 'site_department_slas_unique');
        });
        Schema::table('site_service_slas', function (Blueprint $table) {
            $table->dropUnique('site_service_slas_unique');
            $table->unsignedTinyInteger('service_type')->nullable()->change();
        });

        Schema::create('work_order_department_mismatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->unique()->constrained('work_orders')->cascadeOnDelete();
            $table->string('wo_number')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedTinyInteger('service_type');
            $table->string('service_type_name');
            $table->unsignedBigInteger('department_id');
            $table->string('department_name');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_department_mismatches');

        // Rows saved after the move have no service type. They can't go back, so they are
        // removed (SLAs) or set to Maintenance (work orders) before the columns are required again.
        DB::table('site_service_slas')->whereNull('service_type')->delete();
        Schema::table('site_service_slas', function (Blueprint $table) {
            $table->unsignedTinyInteger('service_type')->nullable(false)->change();
            $table->unique(['site_id', 'service_type', 'priority'], 'site_service_slas_unique');
        });
        Schema::table('site_service_slas', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
        });
        Schema::table('site_service_slas', function (Blueprint $table) {
            $table->dropUnique('site_department_slas_unique');
            $table->dropColumn('department_id');
        });

        DB::table('work_orders')->whereNull('service_type')->update(['service_type' => 1]);
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropForeign(['department_category_id']);
            $table->dropColumn('department_category_id');
            $table->unsignedTinyInteger('service_type')->nullable(false)->change();
        });

        Schema::dropIfExists('department_site');
        Schema::dropIfExists('department_categories');

        Schema::table('departments', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'code']);
            $table->dropColumn(['code', 'service_class']);
        });
    }
};
