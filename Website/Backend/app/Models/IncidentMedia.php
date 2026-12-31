<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class IncidentMedia extends Model
{
    use Audited;
    use HasFactory;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    protected $table = 'incident_media';

    protected $fillable = [
        'incident_id',
        'file_url',
        'uploaded_by',
        'uploaded_at',
    ];

    public $filterable = [
        'incident_id',
        'uploaded_by',
    ];

    public $searchable = [
        'file_url',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
    ];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
