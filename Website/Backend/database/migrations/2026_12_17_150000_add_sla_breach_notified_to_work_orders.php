<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1-35 (FRM-19): the SLA check alerts once per breach. These record when it did, and are
 * cleared when the deadline moves.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->timestamp('sla_response_breach_notified_at')->nullable()->after('target_resolution_at');
            $table->timestamp('sla_resolution_breach_notified_at')->nullable()->after('sla_response_breach_notified_at');
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn(['sla_response_breach_notified_at', 'sla_resolution_breach_notified_at']);
        });
    }
};
