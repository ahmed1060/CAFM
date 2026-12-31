<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Department extends Model
{
    use Audited;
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
        'company_id',
        'code',
        'service_class',
        'name',
        'description',
        'active',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'company_id',
        'code',
        'service_class',
        'active',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'name',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'active' => 'boolean',
        'service_class' => 'integer',
    ];

    /**
     * P1-31 (D1a): a new department is offered at every site of its company (all by default).
     */
    protected static function booted(): void
    {
        static::created(function (Department $department) {
            if ($department->company_id === null) {
                return;
            }
            $siteIds = Site::withoutGlobalScopes()->where('company_id', $department->company_id)->pluck('id');
            $department->sites()->syncWithoutDetaching($siteIds->all());
        });

        // P1-31 (D1): a deleted department frees its code for reuse (as P1-28 does for codes).
        static::deleted(function (Department $department) {
            if ($department->code !== null && ! $department->isForceDeleting()) {
                static::withTrashed()->whereKey($department->id)->toBase()->update(['code' => null]);
            }
        });
    }

    /**
     * P1-31 (D1): the department's categories, in order.
     */
    public function categories(): HasMany
    {
        return $this->hasMany(DepartmentCategory::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * P1-31 (D1a): the sites that offer this department.
     */
    public function sites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class, 'department_site')->withTimestamps();
    }

    /**
     * P1-30 (D2): the company that owns this department.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get users whose primary department_id points at this department (legacy single-dept).
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Users assigned to this department via department_user (multi-department).
     */
    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'department_user')->withTimestamps();
    }
}
