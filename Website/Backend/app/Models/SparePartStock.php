<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * V7 parts catalog: a part's stock at one site. Null means unknown, never zero. The number on hand
 * is written by App\Services\Industrial\StockService only, with a movement for every change.
 */
class SparePartStock extends Model
{
    protected $fillable = [
        'is_test_data',
        'spare_part_id',
        'site_id',
        'quantity_on_hand',
        'min_stock',
        'location',
        'updated_by',
    ];

    protected $casts = [
        'is_test_data' => 'boolean',
        'quantity_on_hand' => 'float',
        'min_stock' => 'float',
        'reorder_notified_at' => 'datetime',
    ];

    public function sparePart(): BelongsTo
    {
        return $this->belongsTo(SparePart::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** True only when both numbers are known and the stock is under the minimum. */
    public function isBelowMinimum(): bool
    {
        return $this->quantity_on_hand !== null && $this->min_stock !== null
            && (float) $this->quantity_on_hand < (float) $this->min_stock;
    }
}
