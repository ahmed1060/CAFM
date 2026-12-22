<?php

namespace App\Events;

use App\Models\ExportBatch;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PERF-FE-06: an export's status and progress, pushed to the user who started it, so the web
 * no longer has to ask every 2 seconds. The payload is the same as GET /exports/{uuid}.
 */
class ExportBatchStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public ExportBatch $batch
    ) {
    }

    /**
     * Progress over the websocket is a nicety: when Reverb is down the error is reported and the
     * export carries on; the web still asks for the status now and then.
     */
    public static function broadcastSafely(ExportBatch $batch): void
    {
        // A plain statement, not an arrow function: broadcast() sends when its PendingBroadcast
        // is destroyed, which must happen inside rescue() for the error to be caught.
        rescue(function () use ($batch): void {
            broadcast(new self($batch));
        }, null, true);
    }

    /**
     * One channel per export: only the user who started it may listen (routes/channels.php).
     *
     * @return array<int, \Illuminate\Broadcasting\PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('export-batches.'.$this->batch->uuid),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ExportBatchUpdated';
    }

    /**
     * @return array{export_batch: array<string, mixed>, message?: string}
     */
    public function broadcastWith(): array
    {
        return $this->batch->toStatusPayload();
    }
}
