<?php

namespace App\Models;

use App\Models\Scopes\HideArchivedSites;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class PpmPlan extends Model
{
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
        'plan_number',
        'name',
        'description',
        'frequency',
        'status',
        'start_date',
        'next_due',
        'last_completed',
        'estimated_duration',
        'assign_due_days',
        'site_id',
        'service_class',
        'created_by',
        'updated_by',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'frequency',
        'status',
        'site_id',
        'service_class',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'plan_number',
        'name',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_date' => 'date',
        'next_due' => 'date',
        'last_completed' => 'date',
        'estimated_duration' => 'decimal:2',
        'assign_due_days' => 'integer',
        'frequency' => 'integer',
        'status' => 'integer',
        'service_class' => 'integer',
    ];

    protected static function booted(): void
    {
        // SoftDeletes only updates deleted_at; the unique index still holds plan_number.
        // Rename on soft delete so re-import can auto-generate the same optional numbers.
        static::deleting(function (PpmPlan $plan) {
            if ($plan->isForceDeleting()) {
                return;
            }

            $original = trim((string) $plan->plan_number);
            if ($original === '' || str_contains($original, '__del__')) {
                return;
            }

            $released = $original . '__del__' . $plan->id;

            static::withoutEvents(function () use ($plan, $released) {
                $plan->newQueryWithoutScopes()
                    ->whereKey($plan->getKey())
                    ->update(['plan_number' => $released]);
            });

            $plan->plan_number = $released;
        });
    }

    /**
     * Get the site that owns this PPM plan.
     */
    public function site(): BelongsTo
    {
        // P1-27: a paused plan keeps pointing at its archived site.
        return $this->belongsTo(Site::class, 'site_id')->withoutGlobalScope(HideArchivedSites::class);
    }

    /**
     * Assets attached to this PPM plan.
     */
    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class, 'asset_ppm_plan')
            ->withTimestamps();
    }

    /**
     * Checklists (templates) attached to this PPM plan via pivot.
     */
    public function checklists(): BelongsToMany
    {
        return $this->belongsToMany(Checklist::class, 'ppm_plan_checklist');
    }

    /**
     * Work orders generated from this PPM plan.
     */
    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'ppm_plan_id');
    }

    /**
     * P1-26: the user who created the plan (empty for plans made before this was recorded).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * P1-26: the user who last edited the plan (empty for plans made before this was recorded).
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }
}
