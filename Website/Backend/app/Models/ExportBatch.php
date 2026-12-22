<?php

namespace App\Models;

use App\Enums\ExportBatchStatus;
use App\Events\ExportBatchStatusUpdated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportBatch extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'type',
        'status',
        'options',
        'stored_path',
        'download_filename',
        'rows_written',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'options' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // PERF-FE-06: every change of status or progress goes to the web over Reverb.
        static::updated(function (ExportBatch $batch): void {
            if ($batch->wasChanged(['status', 'rows_written', 'options'])) {
                ExportBatchStatusUpdated::broadcastSafely($batch);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array{export_batch: array<string, mixed>, message?: string}
     */
    public function toStatusPayload(): array
    {
        $options = is_array($this->options) ? $this->options : [];
        $progress = is_array($options['progress'] ?? null) ? $options['progress'] : null;

        $payload = [
            'export_batch' => [
                'id' => $this->id,
                'uuid' => $this->uuid,
                'type' => $this->type,
                'status' => $this->status,
                'download_filename' => $this->download_filename,
                'rows_written' => $this->rows_written,
                'progress' => $progress,
                'started_at' => $this->started_at?->toIso8601String(),
                'finished_at' => $this->finished_at?->toIso8601String(),
                'created_at' => $this->created_at?->toIso8601String(),
            ],
        ];

        if ($this->status === ExportBatchStatus::COMPLETED) {
            $payload['export_batch']['download_url'] = url('/api/v1/exports/' . $this->uuid . '/download');
            $payload['message'] = 'Export completed.';
        } elseif ($this->status === ExportBatchStatus::FAILED) {
            $payload['export_batch']['error_message'] = $this->error_message;
            $payload['message'] = 'Export failed.';
        } else {
            $payload['message'] = 'Export is still processing.';
        }

        return $payload;
    }
}
