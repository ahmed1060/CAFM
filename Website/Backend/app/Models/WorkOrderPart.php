<?php

namespace App\Models;

use App\Enums\WorkOrderPartStatusEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * V7 S3: one spare part on a work order (corrective or PPM), from the request to the fitting.
 * Status changes go through App\Services\Industrial\WorkOrderPartService only.
 *
 * `part_name` is kept as a read-only alias of `description` for the old endpoints and readers.
 */
class WorkOrderPart extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'work_order_id',
        'asset_id',
        'spare_part_id',
        'part_number',
        'description',
        'quantity',
        'unit',
        'quantity_used',
        'status',
        'reason',
        'po_number',
        'estimated_delivery',
        'decision_note',
        'requested_by',
        'requested_at',
        'approved_by',
        'approved_at',
        'issued_by',
        'issued_at',
        'used_by',
        'used_at',
    ];

    protected $casts = [
        'quantity' => 'float',
        'quantity_used' => 'float',
        'status' => 'integer',
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
        'issued_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function getPartNameAttribute(): ?string
    {
        return $this->description;
    }

    /** The old endpoints answered whole numbers: keep doing so when the quantity is whole. */
    public function legacyQuantity(): int|float
    {
        $quantity = (float) $this->quantity;

        return floor($quantity) === $quantity ? (int) $quantity : $quantity;
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->whereIn('status', WorkOrderPartStatusEnum::live());
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /** V7 parts catalog: the catalog part, on Industrial work orders. */
    public function sparePart(): BelongsTo
    {
        return $this->belongsTo(SparePart::class);
    }

    public function requestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function issuedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function usedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'used_by');
    }
}
