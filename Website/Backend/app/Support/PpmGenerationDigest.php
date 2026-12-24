<?php

namespace App\Support;

use App\Enums\PermissionEnum;
use App\Events\NotificationEvent;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;

/**
 * P1-32 (FRM-16): one notification per site and department after a PPM generator run, in place
 * of one per work order. It goes to the people at that site who can assign PPM work orders
 * (work_orders.assign) and may see that department.
 */
final class PpmGenerationDigest
{
    /** @var array<string, array{site_id: int, department_id: int|null, numbers: list<string>}> */
    private array $groups = [];

    public function add(WorkOrder $workOrder): void
    {
        if ($workOrder->site_id === null) {
            return;
        }

        $siteId = (int) $workOrder->site_id;
        $departmentId = $workOrder->department_id !== null ? (int) $workOrder->department_id : null;
        $key = $siteId.':'.($departmentId ?? 0);

        $this->groups[$key] ??= ['site_id' => $siteId, 'department_id' => $departmentId, 'numbers' => []];
        $this->groups[$key]['numbers'][] = (string) $workOrder->wo_number;
    }

    /**
     * @return int notifications sent
     */
    public function send(?User $sender): int
    {
        if ($sender === null) {
            $this->groups = [];

            return 0;
        }

        $sent = 0;
        foreach ($this->groups as $group) {
            $site = Site::query()->find($group['site_id']);
            if ($site === null) {
                continue;
            }

            $department = $group['department_id'] !== null ? Department::withTrashed()->find($group['department_id']) : null;
            $count = count($group['numbers']);
            $siteName = $site->getTranslation('name', 'en') ?: (string) $site->id;
            $departmentName = $department?->getTranslation('name', 'en');
            $siteNameAr = $site->getTranslation('name', 'ar') ?: $siteName;
            $departmentNameAr = $department?->getTranslation('name', 'ar') ?: $departmentName;

            $receivers = SiteNotificationRecipients::withPermission(
                SiteNotificationRecipients::queryForSiteAndDepartment($group['site_id'], $group['department_id']),
                PermissionEnum::WORK_ORDERS_ASSIGN,
            )->get();

            foreach ($receivers as $receiver) {
                event(new NotificationEvent(
                    receiver: $receiver,
                    sender: $sender,
                    // The web app reads this English title to open the site's open PPM list.
                    title: ['en' => 'New PPM work orders', 'ar' => 'أوامر عمل PPM جديدة'],
                    content: [
                        'en' => sprintf(
                            '%d new PPM work order%s%s at %s %s ready to assign.',
                            $count,
                            $count === 1 ? '' : 's',
                            $departmentName ? ' for '.$departmentName : '',
                            $siteName,
                            $count === 1 ? 'is' : 'are',
                        ),
                        'ar' => sprintf(
                            'عدد أوامر عمل PPM الجديدة الجاهزة للإسناد في %s%s: %d.',
                            $siteNameAr,
                            $departmentNameAr ? ' ('.$departmentNameAr.')' : '',
                            $count,
                        ),
                    ],
                    reference: $site,
                ));
                $sent++;
            }
        }

        $this->groups = [];

        return $sent;
    }
}
