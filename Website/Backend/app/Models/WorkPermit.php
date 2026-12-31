<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Scopes\HideArchivedSites;
use App\Traits\OnlyNewAtOpenSites;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkPermit extends Model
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
        'asset_category_id',
        'checklist_number',
        'name',
        'description',
        'category',
        'work_type',
        'mandatory',
        'last_updated',
        'created_by',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'site_id',
        'asset_category_id',
        'category',
        'work_type',
        'mandatory',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'checklist_number',
        'name',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'mandatory' => 'boolean',
        'last_updated' => 'datetime',
        'category' => 'integer',
        'work_type' => 'integer',
    ];

    /**
     * Site this work permit belongs to.
     */
    public function site(): BelongsTo
    {
        // P1-27: history keeps pointing at its site after the site is archived.
        return $this->belongsTo(Site::class)->withoutGlobalScope(HideArchivedSites::class);
    }

    /**
     * Selected asset category used to link assets (and descendants).
     */
    public function assetCategory(): BelongsTo
    {
        return $this->belongsTo(AssetCategory::class, 'asset_category_id');
    }

    /**
     * Assets associated with this work permit.
     */
    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class, 'asset_work_permit')
            ->withTimestamps();
    }

    /**
     * PPM plans linked indirectly through this work permit's assets
     * (asset_work_permit → asset_ppm_plan → ppm_plans).
     */
    public function linkedPpmPlansQuery(): Builder
    {
        return PpmPlan::query()
            ->whereIn('ppm_plans.id', function ($query) {
                $query->select('asset_ppm_plan.ppm_plan_id')
                    ->from('asset_ppm_plan')
                    ->join('asset_work_permit', 'asset_work_permit.asset_id', '=', 'asset_ppm_plan.asset_id')
                    ->where('asset_work_permit.work_permit_id', $this->getKey());
            });
    }

    /**
     * Tasks for this work permit.
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(WorkPermitTask::class, 'work_permit_id')->orderBy('order');
    }

    /**
     * User who created the work permit.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
