<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Warehouse (step 5.1): one change of a part's stock at a site. Written by
 * App\Services\Industrial\StockService only, and never edited or deleted: a mistake is corrected
 * with a new row.
 */
class SparePartMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'spare_part_id',
        'site_id',
        'type',
        'quantity',
        'balance_after',
        'work_order_part_id',
        'reference',
        'reason',
        'created_by',
    ];

    protected $casts = [
        'type' => 'integer',
        'quantity' => 'float',
        'balance_after' => 'float',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('A stock movement is never edited: add a new one.'));
        static::deleting(fn () => throw new LogicException('A stock movement is never deleted: add a new one.'));
    }

    public function sparePart(): BelongsTo
    {
        return $this->belongsTo(SparePart::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function workOrderPart(): BelongsTo
    {
        return $this->belongsTo(WorkOrderPart::class)->withTrashed();
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
