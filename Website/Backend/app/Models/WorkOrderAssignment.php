<?php

namespace App\Models;

use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOrderAssignment extends Model
{
    use HasFactory;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'work_order_id',
        'assigned_to',
        'assigned_by',
        'remarks',
        'on_hold_comments',
    ];

    /**
     * The one row a work order may have (work_order_id is unique). Taking a technician off
     * soft-deletes it, so giving the work to someone again brings that row back instead of adding one.
     *
     * @param  array<string, mixed>  $values
     */
    public static function put(int $workOrderId, array $values): self
    {
        $assignment = static::withTrashed()->firstOrNew(['work_order_id' => $workOrderId]);
        if ($assignment->trashed()) {
            $assignment->fill(['remarks' => null, 'on_hold_comments' => null]);
            $assignment->{$assignment->getDeletedAtColumn()} = null;
        }
        $assignment->fill($values)->save();

        return $assignment;
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function assignedToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
