<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CC-28: a work order whose technician was taken off it by the system (they left the site, their
 * account was closed, their role or the plan's department changed) says so until it is assigned again.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->timestamp('technician_unavailable_at')->nullable()->after('assigned_to');
            $table->string('technician_unavailable_reason', 40)->nullable()->after('technician_unavailable_at');
            $table->foreignId('unavailable_technician_id')->nullable()->after('technician_unavailable_reason')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unavailable_technician_id');
            $table->dropColumn(['technician_unavailable_at', 'technician_unavailable_reason']);
        });
    }
};
