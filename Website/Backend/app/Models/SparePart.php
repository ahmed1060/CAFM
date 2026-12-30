<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * V7 parts catalog: one maker's part number, used by one company on its Industrial machines.
 * Written through App\Services\Industrial\SparePartCatalogService, which keeps the *_key columns.
 */
class SparePart extends Model
{
    protected $fillable = [
        'company_id',
        'maker',
        'maker_key',
        'part_number',
        'part_number_key',
        'description',
        'description_original',
        'category',
        'spare_class',
        'failure_characteristic',
        'rated_life',
        'unit',
        'created_by',
    ];

    /** Reserved at the site its `stocks` were loaded for (StockService::loadReserved); null = not loaded. */
    public ?float $reservedQuantity = null;

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function places(): HasMany
    {
        return $this->hasMany(AssetSparePart::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(SparePartStock::class);
    }

    public function supplierLinks(): HasMany
    {
        return $this->hasMany(SparePartSupplier::class);
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class, 'spare_part_suppliers')
            ->withPivot(['supplier_part_number', 'lead_time', 'is_preferred'])
            ->withTimestamps();
    }
}
