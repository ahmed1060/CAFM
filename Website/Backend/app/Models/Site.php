<?php

namespace App\Models;

use App\Models\Scopes\HideArchivedSites;
use App\Support\SiteAssetCategories;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Site extends Model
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
        'client_name',
        'address',
    ];

    protected $fillable = [
        // Basic Information
        'company_id',
        'name',
        'site_code',
        'client_name',
        'site_type',
        // Owner decision (Dec 22): Facility / Industrial / Both (SiteDomainEnum).
        'site_domain',
        'status',

        // Location
        'address',
        'city',
        'country',
        'latitude',
        'longitude',
        'qr_scan_radius_meters',

        // Site Manager
        'site_manager_id',

        // SLA Configuration
        'contract_type',
        'working_hours_type',
        'working_hours_start',
        'working_hours_end',

        // Notification Settings (force-synced from company)
        'notification_settings',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'qr_scan_radius_meters' => 'integer',
        'working_hours_start' => 'string',
        'working_hours_end' => 'string',
        'site_type' => 'integer',
        'site_domain' => 'integer',
        'status' => 'integer',
        'contract_type' => 'integer',
        'working_hours_type' => 'integer',
        'notification_settings' => 'array',
        'archived_at' => 'datetime',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'company_id',
        'status',
        'site_type',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'name',
        'client_name',
        'address',
        'city',
    ];

    /**
     * Get the company that owns the site.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** Who archived the site; a deleted account keeps its name here. */
    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by')->withTrashed();
    }

    /**
     * Get the users for the site (via current_site_id).
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'current_site_id');
    }

    /**
     * Get the users assigned to this site via site_memberships (multi-site assignment).
     */
    public function assignedUsers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'site_memberships');
    }

    /**
     * Get the site manager (user).
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'site_manager_id');
    }

    /**
     * Get the zones for the site.
     */
    public function zones(): HasMany
    {
        return $this->hasMany(Zone::class);
    }

    /**
     * Get the assets for the site.
     */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    /**
     * P1-33: the PPM checklists offered at this site (a checklist can be offered at several).
     */
    public function checklists(): BelongsToMany
    {
        return $this->belongsToMany(Checklist::class, 'checklist_site')->withTimestamps();
    }

    /**
     * Get the buildings for the site.
     */
    public function buildings(): HasMany
    {
        return $this->hasMany(Building::class);
    }

    /**
     * Get all units for the site.
     */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    /**
     * Get the employees for the site (users with a non-null employee_id and current_site_id = site id).
     */
    public function employees(): HasMany
    {
        return $this->hasMany(User::class, 'current_site_id')
            ->whereNotNull('employee_id');
    }

    /**
     * Get all work orders for the site.
     */
    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    /**
     * Get the SLA configurations for the site per service and priority.
     */
    public function serviceSlas(): HasMany
    {
        return $this->hasMany(SiteServiceSla::class);
    }

    /**
     * Boot the model.
     *
     * Automatically generate a unique site_code from the English name on create
     * (4-5 alphabetic characters, uppercased). Ensures no redundancy by checking
     * for existing codes and appending incremental suffix if needed.
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new HideArchivedSites());

        // P1-31 (D1a): a new site offers every department of its company (all by default).
        static::created(function (Site $site) {
            if ($site->company_id === null) {
                return;
            }
            $departmentIds = Department::query()->where('company_id', $site->company_id)->pluck('id');
            $site->departments()->syncWithoutDetaching($departmentIds->all());
        });

        // CC-27 (D19): a new site uses the whole asset category tree until its list is edited.
        static::created(fn (Site $site) => SiteAssetCategories::offerAllAt((int) $site->id));

        // P1-35 (FRM-06): the site manager is a member of the site, so they can open it and
        // get its notifications. Set on create, update, assign-manager or import alike.
        static::saved(function (Site $site) {
            if ($site->site_manager_id === null) {
                return;
            }
            if (! $site->wasRecentlyCreated && ! $site->wasChanged('site_manager_id')) {
                return;
            }
            $manager = User::query()->find($site->site_manager_id);
            $manager?->assignedSites()->syncWithoutDetaching([
                $site->id => ['joined_at' => now()],
            ]);
        });

        static::creating(function (Site $site) {
            if ($site->site_code) {
                return;
            }

            $name = $site->name;

            // Extract English name from translatable field
            if (is_array($name)) {
                $englishName = $name['en'] ?? reset($name) ?? '';
            } else {
                $englishName = (string) $name;
            }

            // Keep only letters and take up to 5 characters
            $lettersOnly = preg_replace('/[^A-Za-z]/', '', $englishName) ?? '';
            $baseCode = strtoupper(substr($lettersOnly, 0, 5));

            // Ensure we have a base code of at least 4 characters, pad if needed
            if (strlen($baseCode) < 4) {
                $baseCode = str_pad($baseCode, 4, 'X');
            }

            // Check for uniqueness and append suffix if duplicate exists
            $siteCode = $baseCode;
            $counter = 1;
            // P1-28 (DB-05): codes of deleted and archived sites stay taken; a unique index backs this.
            while (self::withTrashed()->withoutGlobalScope(HideArchivedSites::class)->where('site_code', $siteCode)->exists()) {
                // Append counter to ensure uniqueness (e.g., SITE1, SITE2)
                $suffix = (string) $counter;
                $siteCode = substr($baseCode, 0, 5 - strlen($suffix)) . $suffix;
                $counter++;
            }

            $site->site_code = $siteCode;
        });
    }

    /**
     * P1-31 (D1a): the departments this site offers.
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'department_site')->withTimestamps();
    }

    /**
     * CC-27 (D19): the asset categories, sub categories and types this site uses.
     */
    public function assetCategories(): BelongsToMany
    {
        return $this->belongsToMany(AssetCategory::class, 'asset_category_site')->withTimestamps();
    }
}
