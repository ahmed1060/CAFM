<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use Audited;
    use HasFactory;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'admin_id',
        'two_factor_required',
        'lock_late_ppm_assignment',
        'type',
        'industry',
        'headquarters',
        'contact_email',
        'procurement_email',
        'backoffice_email',
        'contact_phone',
        'enable_multi_site_management',
        'require_sla_configuration',
        'enable_procurement_integration',
        'notification_settings',
        'max_sites',
        'max_assets',
        'max_users',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'type',
        'industry',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'name',
        'headquarters',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'two_factor_required' => 'boolean',
        'lock_late_ppm_assignment' => 'boolean',
        'enable_multi_site_management' => 'boolean',
        'require_sla_configuration' => 'boolean',
        'enable_procurement_integration' => 'boolean',
        'notification_settings' => 'array',
        'max_sites' => 'integer',
        'max_assets' => 'integer',
        'max_users' => 'integer',
        'type' => 'integer',
        'industry' => 'integer',
    ];

    /**
     * Get the sites for the company.
     */
    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }
}
