<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * V7 S3 (decision Q2): copy every row of the two old spare-parts tables into work_order_parts once.
 * Requests become "requested" parts, used parts become "used" parts. Soft-deleted rows are copied
 * with their deleted_at, so the history is kept and stays hidden. Nothing is deleted from the old
 * tables. legacy_source + legacy_id is unique, so running this again copies nothing twice.
 */
return new class () extends Migration {
    private const REQUESTED = 1;

    private const USED = 4;

    public function up(): void
    {
        if (Schema::hasTable('work_order_spare_parts_requests')) {
            $hasDeletedAt = Schema::hasColumn('work_order_spare_parts_requests', 'deleted_at');
            DB::table('work_order_spare_parts_requests')->orderBy('id')->chunkById(500, function ($rows) use ($hasDeletedAt) {
                $insert = [];
                foreach ($rows as $row) {
                    $insert[] = [
                        'work_order_id' => $row->work_order_id,
                        'asset_id' => DB::table('work_orders')->where('id', $row->work_order_id)->value('asset_id'),
                        'description' => $row->part_name,
                        'quantity' => $row->quantity,
                        'unit' => 'pcs',
                        'status' => self::REQUESTED,
                        'reason' => $row->reason,
                        'estimated_delivery' => $row->estimated_delivery,
                        'requested_by' => $row->requested_by,
                        'requested_at' => $row->requested_at ?? $row->created_at,
                        'legacy_source' => 'work_order_spare_parts_requests',
                        'legacy_id' => $row->id,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                        'deleted_at' => $hasDeletedAt ? $row->deleted_at : null,
                    ];
                }
                DB::table('work_order_parts')->insertOrIgnore($insert);
            });
        }

        if (Schema::hasTable('work_order_spare_parts')) {
            DB::table('work_order_spare_parts')->orderBy('id')->chunkById(500, function ($rows) {
                $insert = [];
                foreach ($rows as $row) {
                    $insert[] = [
                        'work_order_id' => $row->work_order_id,
                        'asset_id' => $row->asset_id,
                        'description' => $row->part_name,
                        'quantity' => $row->quantity,
                        'unit' => 'pcs',
                        'quantity_used' => $row->quantity,
                        'status' => self::USED,
                        'po_number' => $row->po_number,
                        'used_at' => $row->created_at,
                        'legacy_source' => 'work_order_spare_parts',
                        'legacy_id' => $row->id,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                        'deleted_at' => $row->deleted_at,
                    ];
                }
                DB::table('work_order_parts')->insertOrIgnore($insert);
            });
        }
    }

    public function down(): void
    {
        DB::table('work_order_parts')->whereNotNull('legacy_source')->delete();
    }
};
