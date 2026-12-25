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

    /** Room for the rest of the message, and for the JSON being encoded once more on its way. */
    private const MAX_ERROR_BYTES = 5000;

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
     * The status without the list of made records, and with as many row messages as fit: the
     * websocket server refuses a message over 10,000 bytes, and the screen would then wait for
     * ever. "errors_truncated" tells the client to ask for the whole list (status_url).
     *
     * @return array{import_batch: array<string, mixed>, message?: string}
     */
    public function broadcastWith(): array
    {
        $payload = $this->batch->fresh()->toStatusPayload();
        if (! isset($payload['import_batch']['result'])) {
            return $payload;
        }

        $result = $payload['import_batch']['result'];
        unset($result['created']);
        $all = array_values($result['errors'] ?? []);
        $result['errors'] = [];
        $size = 0;
        foreach ($all as $error) {
            $size += strlen((string) json_encode($error));
            if ($size > self::MAX_ERROR_BYTES) {
                break;
            }
            $result['errors'][] = $error;
        }
        $result['errors_truncated'] = count($result['errors']) < count($all);
        $payload['import_batch']['result'] = $result;

        return $payload;
    }
}
