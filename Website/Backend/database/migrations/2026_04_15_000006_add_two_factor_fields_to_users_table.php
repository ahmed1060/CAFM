<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('two_factor_verified_at')->nullable()->after('email_verified_at');
            $table->string('two_factor_otp_code')->nullable()->after('two_factor_verified_at');
            $table->timestamp('two_factor_otp_expires_at')->nullable()->after('two_factor_otp_code');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'two_factor_verified_at',
                'two_factor_otp_code',
                'two_factor_otp_expires_at',
            ]);
        });
    }
};
