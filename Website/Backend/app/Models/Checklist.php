<?php

namespace App\Models;

use App\Enums\FrequencyEnum;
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
     * A machine plan that runs by running hours only, or every N months, does not run "monthly" even
     * though the plan holds that frequency as its unit: planSchedules() says what it does.
     *
     * @return list<int>
     */
    public function planFrequencies(): array
    {
        return $this->ppmPlans
            ->filter(fn (PpmPlan $plan) => $plan->runsAtItsFrequency())
            ->pluck('frequency')
            ->filter()
            ->map(fn ($frequency) => (int) $frequency)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Every different schedule of the plans that use the checklist, for display.
     *
     * @return list<array{frequency: int, hours_interval: int|null, calendar_every: int|null}>
     */
    public function planSchedules(): array
    {
        return $this->ppmPlans
            ->filter(fn (PpmPlan $plan) => (bool) $plan->frequency)
            ->map(fn (PpmPlan $plan) => [
                'frequency' => (int) $plan->frequency,
                'hours_interval' => $plan->hours_interval === null ? null : (int) $plan->hours_interval,
                'calendar_every' => $plan->calendar_every === null ? null : (int) $plan->calendar_every,
            ])
            ->unique(fn (array $schedule) => implode('|', array_map(strval(...), $schedule)))
            ->sortBy([['frequency', 'asc'], ['calendar_every', 'asc'], ['hours_interval', 'asc']])
            ->values()
            ->all();
    }

    /** The same schedules as text for the Excel exports; empty when no plan uses the checklist. */
    public function planFrequencyLabels(): string
    {
        $labels = FrequencyEnum::labels();
        $units = [
            FrequencyEnum::DAILY => 'days',
            FrequencyEnum::WEEKLY => 'weeks',
            FrequencyEnum::MONTHLY => 'months',
            FrequencyEnum::QUARTERLY => 'quarters',
            FrequencyEnum::YEARLY => 'years',
        ];

        $texts = array_map(function (array $schedule) use ($labels, $units): string {
            $label = $labels[$schedule['frequency']] ?? (string) $schedule['frequency'];
            $calendar = match (true) {
                $schedule['calendar_every'] === null => $schedule['hours_interval'] === null ? $label : null,
                $schedule['calendar_every'] === 1 => $label,
                default => 'Every '.$schedule['calendar_every'].' '.($units[$schedule['frequency']] ?? $label),
            };
            $hours = $schedule['hours_interval'] === null ? null : 'Every '.$schedule['hours_interval'].' running hours';

            return implode(' or ', array_filter([$hours, $calendar]));
        }, $this->planSchedules());

        return implode(', ', array_unique($texts));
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
