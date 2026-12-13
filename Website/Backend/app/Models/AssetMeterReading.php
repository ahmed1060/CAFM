<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * V7 S4: one reading of a machine's running-hours counter. Written through
 * App\Services\Industrial\RunningHoursSchedule::record() only.
 */
class AssetMeterReading extends Model
{
    protected $fillable = [
        'asset_id',
        'reading',
        'read_at',
        'source',
        'work_order_id',
        'recorded_by',
        'note',
    ];

    protected $casts = [
        'reading' => 'float',
        'read_at' => 'datetime',
        'source' => 'integer',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
