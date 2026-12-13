<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * V7 S4: one asset on a PPM plan (a row of the asset_ppm_plan pivot), with where it stands on a
 * machine-schedule plan: last done (date and counter) and next due (hours and date).
 * The pivot itself is still written by PpmPlan::assets(); this model only reads and keeps the
 * schedule columns.
 */
class AssetPpmSchedule extends Model
{
    protected $table = 'asset_ppm_plan';

    protected $fillable = [
        'last_done_at',
        'last_done_hours',
        'due_hours',
        'due_date',
    ];

    protected $casts = [
        'last_done_at' => 'date',
        'last_done_hours' => 'float',
        'due_hours' => 'float',
        'due_date' => 'date',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PpmPlan::class, 'ppm_plan_id');
    }
}
