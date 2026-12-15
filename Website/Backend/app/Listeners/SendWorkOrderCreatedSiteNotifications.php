<?php

namespace App\Listeners;

use App\Events\NotificationEvent;
use App\Events\WorkOrderCreated;
use App\Models\User;
use App\Support\SiteNotificationRecipients;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Notify admin, supervisor, and site manager users assigned to the same site as the work order.
 */
class SendWorkOrderCreatedSiteNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    /** P1-25 (DB-06): queue the job only once the change that raised the event has committed. */
    public bool $afterCommit = true;

    public function handle(WorkOrderCreated $event): void
    {
        $workOrder = $event->workOrder;
        if (! $workOrder->site_id) {
            return;
        }

        $creator = $event->creator ?: User::find($workOrder->created_by);

        $receivers = SiteNotificationRecipients::queryForSite((int) $workOrder->site_id)->get();

        foreach ($receivers as $receiver) {
            event(new NotificationEvent(
                receiver: $receiver,
                sender: $creator ?? $receiver,
                title: 'New work order created',
                content: 'A new work order ' . $workOrder->wo_number . ' has been created for your site.',
                reference: $workOrder,
                sendEmail: true
            ));
        }
    }
}
