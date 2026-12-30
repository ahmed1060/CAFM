<?php

namespace App\Services\Industrial;

use App\Enums\WorkOrderPartStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Models\SparePart;
use App\Models\WorkOrderPart;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Warehouse, part 3 (step 5.1, docs/v7/WAREHOUSE-DESIGN.md): which parts a site must order again.
 *
 *   at or under the minimum   what is available (on hand less kept for approved requests) fell to it
 *   promised, not there       more was approved than is on the shelf, with or without a minimum
 *
 * A minimum of 0 or none asks for nothing by itself, and a part never counted is not on the list:
 * its number is not known. This is the one place that says so, for the page, the file and the alert.
 */
class ReorderList
{
    /** One row per stock to reorder: id, spare_part_id, site_id, available. */
    public function stocks(?int $siteId = null): QueryBuilder
    {
        // The same parts StockService keeps: approved, not issued, on an open work order.
        $reserved = WorkOrderPart::query()
            ->join('work_orders', 'work_orders.id', '=', 'work_order_parts.work_order_id')
            ->whereNull('work_orders.deleted_at')
            ->where('work_orders.status', '!=', WorkOrderStatusEnum::CLOSED)
            ->when($siteId !== null, fn ($q) => $q->where('work_orders.site_id', $siteId))
            ->whereNotNull('work_order_parts.spare_part_id')
            ->where('work_order_parts.status', WorkOrderPartStatusEnum::APPROVED)
            ->groupBy('work_order_parts.spare_part_id', 'work_orders.site_id')
            ->select('work_order_parts.spare_part_id', 'work_orders.site_id')
            ->selectRaw('SUM(work_order_parts.quantity) AS reserved');
        $available = 'ROUND(s.quantity_on_hand - COALESCE(r.reserved, 0), 2)';

        return DB::table('spare_part_stocks AS s')
            ->leftJoinSub($reserved->toBase(), 'r', fn ($join) => $join
                ->on('r.spare_part_id', '=', 's.spare_part_id')->on('r.site_id', '=', 's.site_id'))
            ->when($siteId !== null, fn ($q) => $q->where('s.site_id', $siteId))
            ->whereNotNull('s.quantity_on_hand')
            ->where(fn ($q) => $q
                ->whereRaw("$available < 0")
                ->orWhere(fn ($w) => $w->where('s.min_stock', '>', 0)->whereRaw("$available <= s.min_stock")))
            ->select('s.id', 's.spare_part_id', 's.site_id')
            ->selectRaw("$available AS available");
    }

    /**
     * Only the catalog parts the site must reorder, the emptiest first.
     *
     * @param  Builder<SparePart>  $parts
     * @return Builder<SparePart>
     */
    public function only(Builder $parts, int $siteId): Builder
    {
        return $parts->select('spare_parts.*')
            ->joinSub($this->stocks($siteId), 'reorder', 'reorder.spare_part_id', '=', 'spare_parts.id')
            ->orderBy('reorder.available');
    }
}
