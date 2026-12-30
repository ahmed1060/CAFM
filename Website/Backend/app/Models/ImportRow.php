<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One spreadsheet row that made a record (BE-14). */
class ImportRow extends Model
{
    protected $fillable = ['import_batch_id', 'row', 'fingerprint', 'record_id', 'created'];

    protected $casts = [
        'row' => 'integer',
        'record_id' => 'integer',
        'created' => 'array',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }
}
