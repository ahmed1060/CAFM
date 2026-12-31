<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * P1-29: a company's default SLA for one priority, used when a site has no SLA of its own.
 */
class CompanyDefaultSla extends Model
{
    use Audited;
    protected $fillable = [
        'company_id',
        'priority',
        'response_time_during_minutes',
        'resolution_time_during_minutes',
        'response_time_after_minutes',
        'resolution_time_after_minutes',
    ];

    protected $casts = [
        'company_id' => 'integer',
        'priority' => 'integer',
        'response_time_during_minutes' => 'integer',
        'resolution_time_during_minutes' => 'integer',
        'response_time_after_minutes' => 'integer',
        'resolution_time_after_minutes' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
