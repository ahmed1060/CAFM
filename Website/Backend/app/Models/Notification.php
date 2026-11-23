<?php

namespace App\Models;

use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Notification extends Model
{
    use HasFactory;
    use HasTranslations;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * @var array<int, string>
     */
    public $translatable = [
        'title',
        'content',
    ];

    protected $fillable = [
        'user_id',
        'title',
        'content',
        'reference_id',
        'reference_type',
        'reference_kind',
        'status',
        'read_at',
        'notification_channels',
        'delivery_statuses',
        'is_global',
    ];

    protected $casts = [
        'status' => 'integer',
        'read_at' => 'datetime',
        'is_global' => 'boolean',
        'delivery_statuses' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Whitelisted attributes for system_logs.old_values / new_values (no relations).
     *
     * @return array<string, mixed>
     */
    public function systemLogSnapshot(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'title' => $this->getTranslations('title'),
            'content' => $this->getTranslations('content'),
            'reference_id' => $this->reference_id,
            'reference_type' => $this->reference_type,
            'reference_kind' => $this->reference_kind,
            'status' => $this->status,
            'read_at' => $this->read_at?->toIso8601String(),
            'notification_channels' => $this->notification_channels,
            'delivery_statuses' => $this->delivery_statuses,
            'is_global' => $this->is_global,
        ];
    }
}
