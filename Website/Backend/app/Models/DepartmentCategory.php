<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/**
 * P1-31 (D1): a department's own categories. They replace the fixed Maintenance categories
 * (MaintenanceCategoryEnum), which stay only to read old requests.
 */
class DepartmentCategory extends Model
{
    use Audited;
    use HasTranslations;
    use SoftDeletes;

    /** @var array<int, string> */
    protected $translatable = ['name'];

    /** @var array<int, string> */
    protected $fillable = ['department_id', 'name', 'active', 'sort_order'];

    /** @var array<string, string> */
    protected $casts = [
        'active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
