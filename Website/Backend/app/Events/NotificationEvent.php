<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationEvent
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public User $receiver;
    public User $sender;
    /** @var array{en: string, ar: string}|string */
    public array|string $title;
    /** @var array{en: string, ar: string}|string|null */
    public array|string|null $content;
    public ?object $reference;
    public bool $sendEmail;
    /** @var string|null one of: sla_breach, daily_summary, weekly_report */
    public ?string $kind;

    public function __construct(
        User $receiver,
        User $sender,
        array|string $title,
        array|string|null $content,
        ?object $reference = null,
        bool $sendEmail = false,
        ?string $kind = null
    ) {
        $this->receiver = $receiver;
        $this->sender = $sender;
        $this->title = $title;
        $this->content = $content;
        $this->reference = $reference;
        $this->sendEmail = $sendEmail;
        $this->kind = $kind;
    }
}
