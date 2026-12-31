<?php

namespace App\Models;

use App\Enums\FrequencyEnum;
use App\Models\Concerns\Audited;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Checklist extends Model
{
    use Audited;
    use HasFactory;
    use HasTranslations;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ppm_checklists';

    /**
     * Translatable attributes.
     *
     * @var array
     */
    protected $translatable = [
        'name',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'site_id',
        'category_id',
        'asset_id',
        'name',
        'duration',
        'safety_notes',
        'description',
        'required_tools',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'category_id',
        'asset_id',
        'site_id',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'name',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'required_tools' => 'array',
    ];

    /**
     * Site this checklist was created/imported for (onboarding or upload site).
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'site_id');
    }

    /**
     * P1-33: a checklist saved with a site (seeders, imports, older code paths) is always
     * offered at that site, so checklist_site never misses ppm_checklists.site_id.
     */
    protected static function booted(): void
    {
        static::saved(function (Checklist $checklist) {
            if ($checklist->site_id !== null && ($checklist->wasRecentlyCreated || $checklist->wasChanged('site_id'))) {
                $checklist->sites()->syncWithoutDetaching([(int) $checklist->site_id]);
            }
        });
    }

    /**
     * P1-33 (owner decision 17 Dec): the sites this checklist is offered at. site_id holds the first.
     */
    public function sites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class, 'checklist_site')->withTimestamps();
    }

    /**
     * @return list<int>
     */
    public function siteIds(): array
    {
        return $this->sites()->pluck('sites.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
    }

    /**
     * PPM plans that use this checklist as a template.
     */
    public function ppmPlans(): BelongsToMany
    {
        return $this->belongsToMany(PpmPlan::class, 'ppm_plan_checklist');
    }

    /**
     * CLS-06: how often the checklist runs is the frequency of the PPM plans that use it. Reads the
     * loaded ppmPlans, so load them with the plans the user may see.
     *
     * @return list<int>
     */
    public function planFrequencies(): array
    {
        return $this->ppmPlans
            ->pluck('frequency')
            ->filter()
            ->map(fn ($frequency) => (int) $frequency)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /** The same as text for the Excel exports; empty when no plan uses the checklist. */
    public function planFrequencyLabels(): string
    {
        $labels = FrequencyEnum::labels();

        return implode(', ', array_map(
            fn (int $frequency): string => $labels[$frequency] ?? (string) $frequency,
            $this->planFrequencies()
        ));
    }

    /**
     * Get the category for this checklist.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    /**
     * Get the specific asset this checklist is assigned to (when not category-wide).
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * Get the maintenance tasks for this checklist.
     */
    public function maintenanceTasks(): HasMany
    {
        return $this->hasMany(MaintenanceTask::class, 'checklist_id')->orderBy('order');
    }

    /**
     * Task groups belonging to this checklist.
     */
    public function taskGroups(): HasMany
    {
        return $this->hasMany(ChecklistTaskGroup::class, 'checklist_id')->orderBy('order');
    }
}
