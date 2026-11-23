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
                $query->where(function ($subQuery) use ($user) {
                    $subQuery->where('user_id', $user->id)
                        ->orWhere('is_global', true);
                })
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
                $query->where(function ($notificationQuery) use ($user) {
                    $notificationQuery->where('user_id', $user->id)
                        ->orWhere('is_global', true);
                })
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
    public function markAsRead(User $user, array $notificationIds): void
    {
        Notification::where('user_id', $user->id)
            ->whereIn('id', $notificationIds)
            ->update(['read_at' => now()]);
    }
}
