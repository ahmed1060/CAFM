<?php

namespace App\Models;

use App\Models\Scopes\HideArchivedSites;
use App\Support\MaintenanceDepartment;
use App\Traits\OnlyNewAtOpenSites;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Builder;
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
    use OnlyNewAtOpenSites;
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
        'hours_interval', // V7 S4: machine schedule
        'calendar_every', // V7 S4: machine schedule
        'status',
        'start_date',
        'next_due',
        'last_completed',
        'estimated_duration',
        'assign_due_days',
        'site_id',
        'department_id',
        'department_category_id',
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
        'department_id',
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
        'hours_interval' => 'integer',
        'calendar_every' => 'integer',
        'status' => 'integer',
        'service_class' => 'integer',
        'department_id' => 'integer',
        'department_category_id' => 'integer',
    ];

    protected static function booted(): void
    {
        // P1-32 (D3, D5): every plan with a site has a department. The forms and the import ask
        // for one; anything that creates a plan without one gets the company's Maintenance.
        static::creating(function (PpmPlan $plan): void {
            if ($plan->department_id !== null || $plan->site_id === null) {
                return;
            }

            $companyId = Site::withoutGlobalScopes()->whereKey($plan->site_id)->value('company_id');
            if ($companyId !== null) {
                $plan->department_id = MaintenanceDepartment::id((int) $companyId);
            }
        });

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
     * P1-32 (D3): the department that does this plan's work. Its PPM work orders copy it.
     */
    /**
     * Plans whose work is Soft or Hard. A plan with no service of its own takes its department's.
     */
    public function scopeOfServiceClass(Builder $query, int $serviceClass): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('service_class', $serviceClass)
            ->orWhere(fn (Builder $none) => $none
                ->whereNull('service_class')
                ->whereHas('department', fn (Builder $d) => $d->where('service_class', $serviceClass))));
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    /**
     * P1-32: optional category inside the department, copied onto the work orders too.
     */
    public function departmentCategory(): BelongsTo
    {
        return $this->belongsTo(DepartmentCategory::class)->withTrashed();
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

    /**
     * CLS-06: false for a machine plan by running hours only, or every N (more than one) of its
     * frequency: there the frequency is only a unit and says nothing about how often it runs.
     */
    public function runsAtItsFrequency(): bool
    {
        return $this->calendar_every === null
            ? $this->hours_interval === null
            : (int) $this->calendar_every === 1;
    }

    /**
     * The same rule for a query.
     *
     * @param  Builder<PpmPlan>  $query
     * @return Builder<PpmPlan>
     */
    public function scopeRunningAtTheirFrequency(Builder $query): Builder
    {
        return $query->where(fn (Builder $plans) => $plans
            ->where('ppm_plans.calendar_every', 1)
            ->orWhere(fn (Builder $classic) => $classic->whereNull('ppm_plans.calendar_every')->whereNull('ppm_plans.hours_interval')));
    }
}
