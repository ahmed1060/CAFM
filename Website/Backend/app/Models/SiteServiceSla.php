<?php

namespace App\Models;

use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiteServiceSla extends Model
{
    use HasFactory;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'site_id',
        'service_type',
        'priority',
        'response_time_during_minutes',
        'resolution_time_during_minutes',
        'response_time_after_minutes',
        'resolution_time_after_minutes',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'site_id',
        'service_type',
        'priority',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'service_type' => 'integer',
        'priority' => 'integer',
    ];

    /**
     * Get the site that owns this SLA configuration.
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
