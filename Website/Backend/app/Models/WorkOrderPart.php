<?php

namespace App\Models;

use App\Enums\StockMovementTypeEnum;
use App\Enums\WorkOrderPartStatusEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        'quantity_returned',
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
        'returned_by',
        'returned_at',
    ];

    protected $casts = [
        'quantity' => 'float',
        'quantity_used' => 'float',
        'quantity_returned' => 'float',
        'status' => 'integer',
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
        'issued_at' => 'datetime',
        'used_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    /**
     * The stock next to a part still waiting (StockService::loadForSite); null = nothing to show.
     *
     * @var array<string, mixed>|null
     */
    public ?array $stockInfo = null;

    /** May the signed-in user issue this part and take it back? Set by StoreKeepers::mark, for the buttons. */
    public bool $mayHandOut = false;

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

    public function returnedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    /** Warehouse: what this part took from the stock and gave back. */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(SparePartMovement::class);
    }

    /**
     * How many may still come back to the shelf: issued from the stock, not used, and nobody has
     * confirmed the return yet. Needs `took_from_stock` (withExists).
     */
    public function returnable(): float
    {
        if (! $this->took_from_stock || $this->quantity_returned !== null) {
            return 0.0;
        }

        return match ((int) $this->status) {
            WorkOrderPartStatusEnum::ISSUED => (float) $this->quantity,
            WorkOrderPartStatusEnum::USED => round((float) $this->quantity - (float) $this->quantity_used, 2),
            default => 0.0,
        };
    }

    /** The same as returnable() > 0, in the database. */
    public function scopeWaitingToReturn(Builder $query): Builder
    {
        return $query->whereNull('quantity_returned')
            ->where(fn (Builder $q) => $q
                ->where('status', WorkOrderPartStatusEnum::ISSUED)
                ->orWhere(fn (Builder $used) => $used->where('status', WorkOrderPartStatusEnum::USED)->whereColumn('quantity_used', '<', 'quantity')))
            ->whereHas('stockMovements', fn ($q) => $q->where('type', StockMovementTypeEnum::ISSUE));
    }

    /** Loads `took_from_stock` with the parts, one query for all of them. */
    public function scopeWithStockUse(Builder $query): Builder
    {
        return $query->withExists(['stockMovements as took_from_stock' => fn ($q) => $q->where('type', StockMovementTypeEnum::ISSUE)]);
    }
}
