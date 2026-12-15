<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1-26 (BE-05): marks the one hidden System account that is shown as the creator of
 * work orders the PPM generator makes. The account itself is made the first time the
 * generator needs it (User::systemAccountId()). It cannot sign in or reset its password,
 * and it is left out of the user list, stats and user management screens.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_system')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_system');
        });
    }
};
