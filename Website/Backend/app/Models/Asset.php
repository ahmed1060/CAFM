<?php

namespace App\Models;

use App\Enums\AssetDomainEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Traits\OnlyNewAtOpenSites;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use Spatie\Translatable\HasTranslations;

class Asset extends Model
{
    use HasFactory;
    use OnlyNewAtOpenSites;
    use HasTranslations;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    protected static function booted(): void
    {
        // P1-34 (INT-12, owner 17 Dec): an asset never moves to another site, whatever path
        // tries it. The form request gives the friendly message; this is the last guard.
        static::updating(function (Asset $asset): void {
            if ($asset->isDirty('site_id') && $asset->getOriginal('site_id') !== null) {
                throw ValidationException::withMessages([
                    'site_id' => 'An asset stays at its site and can\'t be moved to another site.',
                ]);
            }
        });
    }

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
        'serial_number',
        'asset_code',
        'name',
        'category_id',
        'service_class',
        'asset_domain',
        'parent_id',
        'industrial_level',
        'production_line_id',
        'line_area',
        'line_position',
        'criticality',
        'manufacturer',
        'model',
        'site_id',
        'location_details',
        'qr_code_url',
        'installation_date',
        'warranty_expiry',
        'last_maintenance_date',
        'next_maintenance_date',
        'specifications',
        'notes',
        'status',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering. Not category_id: an asset is saved on
     * its type, so AssetController filters by the category with everything under it.
     *
     * `category_id` is not here: it is an exact match, and AssetController filters by the category
     * with everything under it. Both together left nothing but assets saved on that same level.
     *
     * @var array
     */
    public $filterable = [
        'site_id',
        'last_maintenance_date',
        'asset_domain',
        'industrial_level',
        'parent_id',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'serial_number',
        'name',
        'manufacturer',
        'model',
        'last_maintenance_date',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'installation_date' => 'date',
        'warranty_expiry' => 'date',
        'last_maintenance_date' => 'date',
        'next_maintenance_date' => 'date',
        'specifications' => 'array',
        'service_class' => 'integer',
        'asset_domain' => 'integer',
        'industrial_level' => 'integer',
        'line_position' => 'integer',
        'status' => 'integer',
    ];

    /**
     * Get the site that owns the asset.
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Get the category for the asset.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    /**
     * Industrial: the machine (or unit) this asset belongs to.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'parent_id');
    }

    /**
     * Industrial: the units and components under this asset.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Asset::class, 'parent_id');
    }

    /**
     * Industrial: the production line (set on machines; units and components take their machine's line).
     */
    public function productionLine(): BelongsTo
    {
        return $this->belongsTo(ProductionLine::class);
    }

    /**
     * V7 parts catalog: the parts fitted on this machine, unit or component (its BOM).
     */
    public function spareParts(): HasMany
    {
        return $this->hasMany(AssetSparePart::class);
    }

    public function isIndustrial(): bool
    {
        return (int) $this->asset_domain === AssetDomainEnum::INDUSTRIAL;
    }

    /**
     * Get the media for the asset.
     */
    public function media(): HasMany
    {
        return $this->hasMany(AssetMedia::class);
    }

    /**
     * PPM plans associated with this asset.
     */
    public function ppmPlans(): BelongsToMany
    {
        return $this->belongsToMany(PpmPlan::class, 'asset_ppm_plan')
            ->withTimestamps();
    }

    /**
     * Work permits associated with this asset.
     */
    public function workPermits(): BelongsToMany
    {
        return $this->belongsToMany(WorkPermit::class, 'asset_work_permit')
            ->withTimestamps();
    }

    /**
     * Work orders (maintenance history) for this asset.
     */
    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    /**
     * Recent completed work orders for maintenance history (ordered by completed_at desc).
     */
    public function recentMaintenanceWorkOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class)
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at');
    }

    /**
     * PPM + corrective work orders for asset maintenance log (newest activity first).
     */
    public function maintenanceLogWorkOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class)
            ->whereIn('work_order_type', WorkOrderTypeEnum::all())
            ->orderByRaw('COALESCE(completed_at, closed_at, updated_at, created_at) DESC');
    }

    /**
     * Whitelisted attributes for system_logs.old_values / new_values (no relations).
     *
     * @return array<string, mixed>
     */
    public function systemLogSnapshot(): array
    {
        return [
            'id' => $this->id,
            'serial_number' => $this->serial_number,
            'name' => $this->getTranslations('name'),
            'category_id' => $this->category_id,
            'manufacturer' => $this->manufacturer,
            'model' => $this->model,
            'site_id' => $this->site_id,
            'location_details' => $this->location_details,
            'installation_date' => $this->installation_date?->toDateString(),
            'warranty_expiry' => $this->warranty_expiry?->toDateString(),
            'last_maintenance_date' => $this->last_maintenance_date?->toDateString(),
            'next_maintenance_date' => $this->next_maintenance_date?->toDateString(),
            'status' => $this->status,
            'asset_domain' => $this->asset_domain,
            'parent_id' => $this->parent_id,
            'industrial_level' => $this->industrial_level,
            'production_line_id' => $this->production_line_id,
            'line_area' => $this->line_area,
            'line_position' => $this->line_position,
            'criticality' => $this->criticality,
        ];
    }
}
