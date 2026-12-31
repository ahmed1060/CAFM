<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class MaintenanceTask extends Model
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
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'checklist_id',
        'task_group_id',
        'name',
        'description',
        'required',
        'order',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'checklist_id',
        'task_group_id',
        'required',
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
        'required' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Get the checklist that owns this maintenance task.
     */
    public function checklist(): BelongsTo
    {
        return $this->belongsTo(Checklist::class, 'checklist_id');
    }

    /**
     * Optional task group within the checklist.
     */
    /**
     * P1-28 (DB-07): on a work order, the value copied when the task was added to it
     * (task_name, task_description, task_required, task_order, task_group_name, task_group_order);
     * elsewhere, or for an old row with nothing copied, the task's own value.
     */
    public function onWorkOrder(string $field): mixed
    {
        $copied = $this->pivot?->getAttribute('task_'.$field);
        if ($copied !== null) {
            return $copied;
        }

        return match ($field) {
            'name' => $this->getTranslations('name'),
            'group_name' => $this->relationLoaded('taskGroup') ? $this->taskGroup?->getTranslations('name') : null,
            'group_order' => $this->relationLoaded('taskGroup') ? $this->taskGroup?->order : null,
            default => $this->getAttribute($field),
        };
    }

    public function taskGroup(): BelongsTo
    {
        return $this->belongsTo(ChecklistTaskGroup::class, 'task_group_id');
    }

    /**
     * Work orders that include this maintenance task.
     */
    public function workOrders(): BelongsToMany
    {
        return $this->belongsToMany(WorkOrder::class, 'work_order_maintenance_tasks')
            ->withPivot('completed', 'completed_at', 'completed_by', 'notes')
            ->withTimestamps();
    }
}
