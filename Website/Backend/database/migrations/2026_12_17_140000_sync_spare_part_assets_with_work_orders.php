<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * P1-34 (INT-23): a spare part's asset is its work order's asset. Parts saved before a work
 * order's asset was corrected still show the old asset; this brings them in line once.
 * From now on WorkOrder keeps them in line when its asset changes.
 */
return new class () extends Migration {
    public function up(): void
    {
        DB::table('work_order_spare_parts')
            ->join('work_orders', 'work_orders.id', '=', 'work_order_spare_parts.work_order_id')
            ->where(function ($q) {
                $q->whereColumn('work_order_spare_parts.asset_id', '!=', 'work_orders.asset_id')
                    ->orWhere(fn ($q2) => $q2->whereNull('work_order_spare_parts.asset_id')->whereNotNull('work_orders.asset_id'))
                    ->orWhere(fn ($q2) => $q2->whereNotNull('work_order_spare_parts.asset_id')->whereNull('work_orders.asset_id'));
            })
            ->update(['work_order_spare_parts.asset_id' => DB::raw('work_orders.asset_id')]);
    }

    public function down(): void
    {
        // Nothing to undo: the old values were wrong.
    }
};
