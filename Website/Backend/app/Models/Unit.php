<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Unit extends Model
{
    use Audited;
    use HasFactory;
    use HasTranslations;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * @var array<int, string>
     */
    protected $translatable = [
        'name',
        'description',
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'site_id',
        'building_id',
        'floor_id',
        'name',
        'description',
        'unit_code',
        'status',
    ];

    /**
     * @var array<int, string>
     */
    public $filterable = [
        'site_id',
        'building_id',
        'floor_id',
        'status',
    ];

    /**
     * @var array<int, string>
     */
    public $searchable = [
        'name',
        'description',
        'unit_code',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'status' => 'integer',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }
}
