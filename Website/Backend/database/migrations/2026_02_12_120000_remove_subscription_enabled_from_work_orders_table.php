<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            if (Schema::hasColumn('work_orders', 'subscription_enabled')) {
                $table->dropColumn('subscription_enabled');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // P1-28 (DB-11): no migration in this repo creates work_orders.subscription_enabled, so
        // up() drops nothing on a fresh install and there is nothing to put back.
    }
};
