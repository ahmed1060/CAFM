<?php

use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A PPM whose plan has no days was due at 12:01 AM of its own due day. It now has the whole day
 * (docs/CONCEPT-CHANGES.md, CC-1). Only open orders move; finished ones keep the deadline they were
 * measured against. An order whose deadline moved for another reason (a hold) is left alone.
 */
return new class () extends Migration {
    public function up(): void
    {
        $this->move('00:01:00', '1 00:01:00');
    }

    public function down(): void
    {
        $this->move('1 00:01:00', '00:01:00');
    }

    private function move(string $from, string $to): void
    {
        DB::table('work_orders')
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id')
            ->whereNull('assignment_expires_at')
            ->whereNull('completed_at')
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->whereRaw('target_resolution_at = ADDTIME(CAST(ppm_due_date AS DATETIME), ?)', [$from])
            ->update(['target_resolution_at' => DB::raw("ADDTIME(CAST(ppm_due_date AS DATETIME), '{$to}')")]);
    }
};
