<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Scopes\HideArchivedSites;
use App\Traits\OnlyNewAtOpenSites;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Incident extends Model
{
    use Audited;
    use HasFactory;
    use OnlyNewAtOpenSites;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'site_id',
        'building_id',
        'floor_id',
        'incident_number',
        'title',
        'type',
        'classification',
        'severity',
        'status',
        'reported_by_id',
        'description',
        'specific_location',
        'injured_affected_persons',
        'witnesses',
        'immediate_actions_taken',
        'contributing_factors',
        'additional_comments',
        'violation',
        'escalation_required',
        'occurred_at',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'site_id',
        'type',
        'classification',
        'severity',
        'status',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'incident_number',
        'title',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'occurred_at' => 'datetime',
        'building_id' => 'integer',
        'floor_id' => 'integer',
        'classification' => 'integer',
        'severity' => 'integer',
        'status' => 'integer',
        'injured_affected_persons' => 'array',
        'witnesses' => 'array',
        'contributing_factors' => 'array',
        'violation' => 'boolean',
        'escalation_required' => 'boolean',
    ];

    public function site(): BelongsTo
    {
        // P1-27: history keeps pointing at its site after the site is archived.
        return $this->belongsTo(Site::class)->withoutGlobalScope(HideArchivedSites::class);
    }

    /** Where it happened (CLS-05). A deleted building or floor stays readable, as history. */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class)->withTrashed();
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class)->withTrashed();
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(IncidentMedia::class);
    }
}
