<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Owner decision (Dec 28, IC-23): where a user may work, the web, the mobile app or both.
 * Every existing user keeps both.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('web_access')->default(true)->after('status');
            $table->boolean('mobile_access')->default(true)->after('web_access');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['web_access', 'mobile_access']);
        });
    }
};
