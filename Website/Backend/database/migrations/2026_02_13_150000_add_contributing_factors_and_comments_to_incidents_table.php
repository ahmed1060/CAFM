<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->json('contributing_factors')->nullable()->after('immediate_actions_taken');
            $table->text('additional_comments')->nullable()->after('contributing_factors');
        });
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropColumn([
                'contributing_factors',
                'additional_comments',
            ]);
        });
    }
};
