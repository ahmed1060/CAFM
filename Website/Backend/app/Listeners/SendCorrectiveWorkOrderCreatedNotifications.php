<?php

namespace App\Listeners;

use App\Enums\UserRoleEnum;
use App\Events\CorrectiveWorkOrderCreated;
use App\Events\NotificationEvent;
use App\Models\User;
use App\Support\SiteNotificationRecipients;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendCorrectiveWorkOrderCreatedNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    /** P1-25 (DB-06): queue the job only once the change that raised the event has committed. */
    public bool $afterCommit = true;

    public function handle(CorrectiveWorkOrderCreated $event): void
    {
        $workOrder = $event->workOrder;
        if (! $workOrder->site_id) {
            return;
        }

        $creator = $event->creator ?: User::find($workOrder->created_by);

        $receivers = SiteNotificationRecipients::queryForSite((int) $workOrder->site_id)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', [
                UserRoleEnum::SUPERVISOR,
                UserRoleEnum::SITE_MANAGER,
            ]))
            ->get();

        foreach ($receivers as $receiver) {
            event(new NotificationEvent(
                receiver: $receiver,
                sender: $creator ?? $receiver,
                title: 'New corrective request created',
                content: 'A new corrective work order ' . $workOrder->wo_number . ' has been created for your site.',
                reference: $workOrder,
                sendEmail: true
            ));
        }
    }
}
