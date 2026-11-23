<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     * Adds Violation (Y/N) and Escalation Required (Y/N) as nullable booleans.
     */
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->boolean('violation')->nullable()->after('additional_comments');
            $table->boolean('escalation_required')->nullable()->after('violation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropColumn(['violation', 'escalation_required']);
        });
    }
};
