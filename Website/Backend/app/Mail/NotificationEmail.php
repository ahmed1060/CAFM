<?php

namespace App\Mail;

use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NotificationEmail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public Notification $notification;

    public function __construct(Notification $notification)
    {
        $this->notification = $notification;
    }

    public function build(): self
    {
        $this->notification->loadMissing('user');

        $subject = method_exists($this->notification, 'getTranslation')
            ? (string) $this->notification->getTranslation('title', 'en')
            : (is_array($this->notification->title) ? (string) ($this->notification->title['en'] ?? reset($this->notification->title) ?? '') : (string) $this->notification->title);

        return $this->subject($subject)
            ->view('emails.notifications.generic')
            ->with([
                'notification' => $this->notification,
                'recipient_name' => $this->notification->user?->full_name,
            ]);
    }
}
