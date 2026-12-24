<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CC-23: a PPM hold has a reason, an expected end and a supervisor's decision. Only a spare part
 * stops the time on its own; the time that a hold stops moves both the SLA and the PPM's due date.
 *
 * work_orders.ppm_due_shift_minutes: minutes of approved hold added to the PPM's due date.
 * work_orders.ppm_due_frozen_since: set while a hold stops the PPM's time.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('ppm_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->string('reason', 30);
            $table->text('remarks')->nullable();
            $table->dateTime('expected_until')->nullable();
            $table->boolean('needs_approval');
            // null while waiting for the supervisor; approved or rejected after.
            $table->string('decision', 10)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            // While the hold stops the time: when it started. The minutes it added so far.
            $table->dateTime('frozen_since')->nullable();
            $table->unsignedInteger('applied_minutes')->default(0);
            $table->dateTime('lapsed_at')->nullable();
            $table->dateTime('extension_until')->nullable();
            $table->foreignId('extension_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('extension_requested_at')->nullable();
            $table->unsignedTinyInteger('previous_status');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('ended_at')->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['work_order_id', 'ended_at']);
            $table->index(['ended_at', 'frozen_since', 'expected_until']);
        });

        Schema::table('work_orders', function (Blueprint $table) {
            $table->unsignedInteger('ppm_due_shift_minutes')->default(0)->after('assignment_expires_at');
            $table->dateTime('ppm_due_frozen_since')->nullable()->after('ppm_due_shift_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn(['ppm_due_shift_minutes', 'ppm_due_frozen_since']);
        });

        Schema::dropIfExists('ppm_holds');
    }
};
