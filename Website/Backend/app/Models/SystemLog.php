<?php

namespace App\Models;

use App\Enums\SystemLogAction;
use App\Models\Scopes\HideArchivedSites;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class SystemLog extends Model
{
    use UseBaseQueryBuilder;

    public $timestamps = false;

    /**
     * The lines the cards and a user's page show. Sign-ins, accounts, permissions and plain changes
     * of records are read by the super admin only (decision A1).
     */
    public function scopeForEveryone(Builder $query): void
    {
        $query->whereNotIn('action', SystemLogAction::superAdminOnly());
    }

    /** Step 5.3: a line is written once. Only the retention command moves old lines out, by itself. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('A line of the audit log cannot be changed.'));
        static::deleting(fn () => throw new LogicException('A line of the audit log cannot be deleted.'));
    }

    /**
     * @var array<int, string>
     */
    public $filterable = [
        'action',
        'site_id',
        'company_id',
        'subject_type',
        'subject_id',
        'actor_type',
        'actor_id',
    ];

    protected $fillable = [
        'uuid',
        'subject_id',
        'subject_type',
        'actor_id',
        'actor_type',
        'action',
        'old_values',
        'new_values',
        'metadata',
        'site_id',
        'company_id',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function subject(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'subject_type', 'subject_id');
    }

    public function actor(): MorphTo
    {
        // A deleted person keeps their name on what they did.
        return $this->morphTo(__FUNCTION__, 'actor_type', 'actor_id')->withTrashed();
    }

    public function site(): BelongsTo
    {
        // P1-27: history keeps pointing at its site after the site is archived.
        return $this->belongsTo(Site::class)->withoutGlobalScope(HideArchivedSites::class)->withTrashed();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }
}
