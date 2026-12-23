<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * V7 parts catalog: one place a catalog part is fitted on a machine, unit or component (the
 * machine's parts list, or BOM). An empty quantity means "not given", never 1.
 */
class AssetSparePart extends Model
{
    protected $fillable = [
        'asset_id',
        'spare_part_id',
        'assembly_no',
        'assembly_group',
        'position',
        'place_key',
        'quantity',
        'unit',
        'is_critical',
        'electrical_tag',
        'process_unit',
        'source_document',
        'source_page',
        'note',
        'created_by',
    ];

    protected $casts = [
        'quantity' => 'float',
        'is_critical' => 'boolean',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function sparePart(): BelongsTo
    {
        return $this->belongsTo(SparePart::class);
    }
}
