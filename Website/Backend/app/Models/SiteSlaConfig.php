<?php

namespace App\Models;

use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiteSlaConfig extends Model
{
    use HasFactory;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    protected $fillable = [
        'site_id',
        'priority_level',
        'response_time_minutes',
        'resolution_time_minutes',
    ];

    protected $casts = [
        'response_time_minutes' => 'integer',
        'resolution_time_minutes' => 'integer',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
