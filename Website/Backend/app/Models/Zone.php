<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Zone extends Model
{
    use Audited;
    use HasFactory;
    use HasTranslations;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * Translatable attributes.
     *
     * @var array
     */
    protected $translatable = [
        'name',
        'zone_type',
        'description',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'site_id',
        'building_id',
        'name',
        'zone_type',
        'description',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'site_id',
        'building_id',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'name',
        'zone_type',
        'description',
    ];

    /**
     * Get the site that owns the zone.
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Get the building that owns the zone.
     */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }
}
