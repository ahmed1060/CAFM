<?php

namespace App\Services;

use App\Enums\NotificationReadEnum;
use App\Enums\NotificationStatusEnum;
use App\Models\Notification;
use App\Models\User;
use App\Repositories\NotificationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class NotificationService extends BaseService
{
    public function __construct(private NotificationRepository $notificationRepository)
    {
        parent::__construct($notificationRepository);
    }

    /**
     * List notifications for the given user with optional read filter.
     *
     * @return Collection|LengthAwarePaginator|array
     */
    public function listForUser(User $user)
    {
        return $this->notificationRepository->list(
            withRelations: ['user', 'reference'],
            orderBy: 'created_at',
            orderType: 'desc',
            enableDefaultSort: true,
            callback: function ($query) use ($user) {
                // P1-39 (PERF-07a): a feed is the user's own rows only. The old `OR is_global` made
                // MySQL skip the user index on every read; nothing in the app creates global rows.
                $query->where('user_id', $user->id)
                    ->where('status', NotificationStatusEnum::VISIBLE);

                if (request('is_read')) {
                    if ((int) request('is_read') === NotificationReadEnum::READ) {
                        $query->whereNotNull('read_at');
                    }

                    if ((int) request('is_read') === NotificationReadEnum::UNREAD) {
                        $query->whereNull('read_at');
                    }
                }
            }
        );
    }

    /**
     * Get unread notifications count for the given user.
     */
    public function getUnreadCountForUser(User $user): int
    {
        return $this->notificationRepository->count(
            callback: function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->where('status', NotificationStatusEnum::VISIBLE)
                    ->whereNull('read_at');
            }
        );
    }

    /**
     * Bulk mark notifications as read for the given user.
     *
     * @param array<int> $notificationIds
     */
    public function markAllAsRead(User $user): int
    {
        // P1-39 (PERF-07): one UPDATE instead of loading every notification first.
        return Notification::where('user_id', $user->id)
            ->where('status', NotificationStatusEnum::VISIBLE)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function markAsRead(User $user, array $notificationIds): void
    {
        Notification::where('user_id', $user->id)
            ->whereIn('id', $notificationIds)
            ->update(['read_at' => now()]);
    }
}
