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
