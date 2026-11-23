<?php

namespace App\Models;

use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOrderSparePart extends Model
{
    use HasFactory;
    use SoftDeletes;
    use UseBaseQueryBuilder;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'work_order_id',
        'asset_id',
        'part_name',
        'quantity',
        'po_number',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
