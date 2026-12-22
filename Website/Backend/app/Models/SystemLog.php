<?php

namespace App\Models;

use App\Models\Scopes\HideArchivedSites;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SystemLog extends Model
{
    use UseBaseQueryBuilder;

    public $timestamps = false;

    /**
     * @var array<int, string>
     */
    public $filterable = [
        'action',
        'site_id',
        'company_id',
        'subject_type',
        'subject_id',
        'actor_type',
        'actor_id',
    ];

    protected $fillable = [
        'uuid',
        'subject_id',
        'subject_type',
        'actor_id',
        'actor_type',
        'action',
        'old_values',
        'new_values',
        'metadata',
        'site_id',
        'company_id',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function subject(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'subject_type', 'subject_id');
    }

    public function actor(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'actor_type', 'actor_id');
    }

    public function site(): BelongsTo
    {
        // P1-27: history keeps pointing at its site after the site is archived.
        return $this->belongsTo(Site::class)->withoutGlobalScope(HideArchivedSites::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
