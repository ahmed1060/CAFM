<?php

namespace App\Models;

use App\Enums\ImportBatchStatus;
use App\Enums\SystemLogAction;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatch extends Model
{
    use Audited;

    /** The file that was sent leaves a line; how far the job got doesn't. */
    protected static function auditedEvents(): array
    {
        return [SystemLogAction::RECORD_CREATED];
    }

    protected $fillable = [
        'uuid',
        'user_id',
        'type',
        'status',
        'queue_batch_id',
        'total_chunks',
        'processed_chunks',
        'options',
        'stored_path',
        'original_filename',
        'result',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'options' => 'array',
        'result' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array{import_batch: array<string, mixed>, message?: string}
     */
    public function toStatusPayload(): array
    {
        $payload = [
            'import_batch' => [
                'id' => $this->id,
                'uuid' => $this->uuid,
                'type' => $this->type,
                'status' => $this->status,
                'original_filename' => $this->original_filename,
                'total_chunks' => $this->total_chunks,
                'processed_chunks' => $this->processed_chunks,
                'started_at' => $this->started_at?->toIso8601String(),
                'finished_at' => $this->finished_at?->toIso8601String(),
                'created_at' => $this->created_at?->toIso8601String(),
            ],
        ];

        if ($this->status === ImportBatchStatus::COMPLETED && is_array($this->result)) {
            $payload['import_batch']['result'] = $this->result;
            $payload['message'] = 'Import completed.';
        } elseif ($this->status === ImportBatchStatus::FAILED) {
            $payload['import_batch']['error_message'] = $this->error_message;
            // BE-14: what was saved before it stopped.
            if (is_array($this->result)) {
                $payload['import_batch']['result'] = $this->result;
            }
            $payload['message'] = 'Import failed.';
        } elseif ($this->status === ImportBatchStatus::PENDING || $this->status === ImportBatchStatus::PROCESSING) {
            $payload['message'] = 'Import is still processing.';
        }

        return $payload;
    }
}
