<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * V7 parts catalog: one supplier of one catalog part, with the supplier's own part number and lead time.
 */
class SparePartSupplier extends Model
{
    protected $fillable = [
        'is_test_data',
        'spare_part_id',
        'supplier_id',
        'supplier_part_number',
        'lead_time',
        'is_preferred',
    ];

    protected $casts = [
        'is_test_data' => 'boolean',
        'is_preferred' => 'boolean',
    ];

    public function sparePart(): BelongsTo
    {
        return $this->belongsTo(SparePart::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
