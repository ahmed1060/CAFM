<?php

namespace App\Models;

use App\Support\WorkOrderExecution;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOrderStatusHistory extends Model
{
    use HasFactory;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'work_order_status_history';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'work_order_id',
        'status',
        'changed_by',
        'comments',
        'created_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => 'integer',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // P1-18: "by X on behalf of Y: reason" when a supervisor acts for the assignee.
        static::creating(function (self $history) {
            $history->comments = app(WorkOrderExecution::class)
                ->decorateHistoryComments((int) $history->work_order_id, $history->comments);
        });
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function changedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
