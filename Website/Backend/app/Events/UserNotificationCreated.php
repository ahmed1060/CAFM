<?php

namespace App\Events;

use App\Models\Notification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired after a dashboard {@see Notification} row is persisted (database + delivery metadata).
 * Subscribe with Echo: private(`App.Models.User.${userId}`).listen('.UserNotificationCreated', ...)
 */
class UserNotificationCreated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public Notification $notification
    ) {
    }

    /**
     * @return array<int, \Illuminate\Broadcasting\PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.'.$this->notification->user_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'UserNotificationCreated';
    }

    /**
     * @return array{notification: array<string, mixed>}
     */
    public function broadcastWith(): array
    {
        $n = $this->notification->fresh();

        return [
            'notification' => [
                'id' => $n->id,
                'user_id' => $n->user_id,
                'title' => $n->title,
                'content' => $n->content,
                'reference_id' => $n->reference_id,
                'reference_type' => $n->reference_type,
                'status' => $n->status,
                'is_global' => $n->is_global,
                'read_at' => $n->read_at?->toDateTimeString(),
                'created_at' => $n->created_at?->toDateTimeString(),
                'updated_at' => $n->updated_at?->toDateTimeString(),
                'delivery_statuses' => $n->delivery_statuses,
            ],
        ];
    }
}
