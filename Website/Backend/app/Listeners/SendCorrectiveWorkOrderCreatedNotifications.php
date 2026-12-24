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

    /** P1-37 (BE-13): one try, so a retry never notifies the same people twice. */
    public int $tries = 1;

    public int $timeout = 120;

    public function handle(CorrectiveWorkOrderCreated $event): void
    {
        $workOrder = $event->workOrder;
        if (! $workOrder->site_id) {
            return;
        }

        $creator = $event->creator ?: User::find($workOrder->created_by);

        // P1-32 (FRM-16): site managers, plus the supervisors and company admins of the
        // request's department.
        $receivers = SiteNotificationRecipients::queryForSiteAndDepartment(
            (int) $workOrder->site_id,
            $workOrder->department_id !== null ? (int) $workOrder->department_id : null,
        )
            ->whereHas('roles', fn ($q) => $q->whereIn('name', [
                UserRoleEnum::SUPERVISOR,
                UserRoleEnum::SITE_MANAGER,
                UserRoleEnum::ADMIN,
            ]))
            ->get();

        foreach ($receivers as $receiver) {
            event(new NotificationEvent(
                receiver: $receiver,
                sender: $creator ?? $receiver,
                title: ['en' => 'New corrective request created', 'ar' => 'تم إنشاء طلب تصحيحي جديد'],
                content: [
                    'en' => 'A new corrective work order ' . $workOrder->wo_number . ' has been created for your site.',
                    'ar' => 'تم إنشاء أمر عمل تصحيحي جديد ' . $workOrder->wo_number . ' في موقعك.',
                ],
                reference: $workOrder,
                sendEmail: true
            ));
        }
    }
}
