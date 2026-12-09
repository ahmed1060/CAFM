<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/**
 * A production line of a site (V7 / CAFM Industrial, S1).
 */
class ProductionLine extends Model
{
    use HasTranslations;
    use SoftDeletes;

    protected $translatable = ['name'];

    protected $fillable = [
        'site_id',
        'name',
        'code',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Machines on the line (children take the line from their machine).
     */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }
}
