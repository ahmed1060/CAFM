<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Add soft deletes to all model tables.
     *
     * Safe for partially-migrated environments:
     * - checks table exists
     * - checks column does not already exist
     */
    public function up(): void
    {
        $tables = [
            'asset_categories',
            'asset_media',
            'assets',
            'buildings',
            'companies',
            'departments',
            'device_tokens',
            'fcm_tokens',
            'floors',
            'incident_media',
            'incidents',
            'maintenance_tasks',
            'notifications',
            'ppm_checklists',
            'ppm_plans',
            'site_service_slas',
            'site_sla_configs',
            'sites',
            'users',
            'work_order_assignments',
            'work_order_media',
            'work_order_spare_parts_requests',
            'work_order_status_history',
            'work_orders',
            'work_permit_tasks',
            'work_permits',
            'zones',
        ];

        foreach ($tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (Schema::hasColumn($tableName, 'deleted_at')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'asset_categories',
            'asset_media',
            'assets',
            'buildings',
            'companies',
            'departments',
            'device_tokens',
            'fcm_tokens',
            'floors',
            'incident_media',
            'incidents',
            'maintenance_tasks',
            'notifications',
            'ppm_checklists',
            'ppm_plans',
            'site_service_slas',
            'site_sla_configs',
            'sites',
            'users',
            'work_order_assignments',
            'work_order_media',
            'work_order_spare_parts_requests',
            'work_order_status_history',
            'work_orders',
            'work_permit_tasks',
            'work_permits',
            'zones',
        ];

        foreach ($tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (! Schema::hasColumn($tableName, 'deleted_at')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};

