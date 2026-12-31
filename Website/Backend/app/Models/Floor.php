<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Floor extends Model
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
        'description',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'building_id',
        'name',
        'description',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'building_id',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'name',
        'description',
    ];

    /**
     * Get the building that owns the floor.
     */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    /**
     * Get the units on this floor.
     */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }
}
