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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->foreignId('department_id')->nullable(); // Foreign key constraint will be added after departments table is created

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // P1-28 (DB-11): the departments rollback already dropped this key.
        $hasDepartmentKey = collect(Schema::getForeignKeys('users'))
            ->contains(fn ($key) => $key['columns'] === ['department_id']);

        Schema::table('users', function (Blueprint $table) use ($hasDepartmentKey) {
            if ($hasDepartmentKey) {
                $table->dropForeign(['department_id']);
            }
            $table->dropColumn(['phone', 'department_id']);
        });
    }
};
