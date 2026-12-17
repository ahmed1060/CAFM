<?php

namespace App\Events;

use App\Models\ImportBatch;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ImportBatchStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public ImportBatch $batch
    ) {
    }

    /**
     * P1-39 (BE-15): progress over the websocket is a nicety. When Reverb is down the error is
     * reported and the import carries on; clients still poll the import batch.
     */
    public static function broadcastSafely(ImportBatch $batch): void
    {
        // A plain statement, not an arrow function: broadcast() sends when its PendingBroadcast
        // is destroyed, which must happen inside rescue() for the error to be caught.
        rescue(function () use ($batch): void {
            broadcast(new self($batch));
        }, null, true);
    }

    /**
     * @return array<int, \Illuminate\Broadcasting\PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('import-batches.'.$this->batch->user_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ImportBatchUpdated';
    }

    /**
     * @return array{import_batch: array<string, mixed>, message?: string}
     */
    public function broadcastWith(): array
    {
        return $this->batch->fresh()->toStatusPayload();
    }
}
