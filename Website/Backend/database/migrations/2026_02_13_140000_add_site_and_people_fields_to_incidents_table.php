<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->after('id')->constrained('sites')->nullOnDelete();
            $table->string('specific_location', 500)->nullable()->after('description');
            $table->json('injured_affected_persons')->nullable()->after('specific_location');
            $table->json('witnesses')->nullable()->after('injured_affected_persons');
            $table->text('immediate_actions_taken')->nullable()->after('witnesses');
        });
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropForeign(['site_id']);
            $table->dropColumn([
                'specific_location',
                'injured_affected_persons',
                'witnesses',
                'immediate_actions_taken',
            ]);
        });
    }
};
