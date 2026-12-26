<?php

namespace App\Http\Controllers\Dashboard\Notifications;

use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\NotificationResource;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        private NotificationService $notificationService
    ) {
    }

    /**
     * List notifications for the authenticated dashboard user.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $this->notificationService->listForUser($user);

        return NotificationResource::collection($notifications);
    }

    /**
     * Show one notification and mark it as read.
     */
    public function show(Request $request, Notification $notification)
    {
        $user = $request->user();

        if ($notification->user_id !== $user->id) {
            abort(403, 'You are not allowed to view this notification.');
        }

        if (! $notification->read_at) {
            $this->notificationService->update($notification, ['read_at' => now()]);
        }

        return NotificationResource::make($notification->fresh());
    }

    /**
     * Mark one of the current user's notifications as read. Asking again keeps the first read time.
     */
    public function markAsRead(Request $request, Notification $notification)
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403, 'You are not allowed to change this notification.');
        }

        if (! $notification->read_at) {
            $this->notificationService->update($notification, ['read_at' => now()]);
        }

        return NotificationResource::make($notification->fresh());
    }

    /**
     * Bulk mark current user's notifications as read.
     */
    public function markMyNotificationsAsRead(Request $request)
    {
        $user = $request->user();
        $this->notificationService->markAllAsRead($user);

        return NotificationResource::collection($this->notificationService->listForUser($user));
    }

    /**
     * Get unread notifications count for the authenticated user.
     */
    public function unreadNotificationsCount(Request $request)
    {
        $user = $request->user();
        $unreadCount = $this->notificationService->getUnreadCountForUser($user);

        return $this->responseWithData([
            'unread_notifications_count' => $unreadCount,
        ]);
    }
}
