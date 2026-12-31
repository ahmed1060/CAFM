<?php

namespace App\Support;

use App\Enums\PpmHoldReasonEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Events\NotificationEvent;
use App\Mail\SparePartsRequestMail;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

/**
 * P1-35 (FRM-17): one notification for each step of a work order after it is assigned, sent to
 * the people who act next.
 *
 * - Waiting for review: the department's supervisors at the site.
 * - Technician changed: the technician who was taken off (the new one hears from the assign).
 * - Sent back to the same technician: that technician, with the supervisor's remarks.
 * - On hold, closed: the requester (who reported it, and who created it when that differs).
 * - Spare parts asked for: the company's procurement address and the department's supervisors.
 *
 * Nobody hears about their own action, and the hidden System account and inactive users never
 * get notifications. The listener saves notifications only after the database change commits.
 */
final class WorkOrderNotifier
{
    /**
     * The text a technician gets when an order is assigned to them. The services that assign send
     * it themselves.
     *
     * @return array{en: string, ar: string}
     */
    public static function assignedText(WorkOrder $workOrder, bool $onHold = false): array
    {
        return [
            'en' => 'You have been assigned work order ' . $workOrder->wo_number
                . ($onHold ? '. It is on hold until a supervisor resumes it.' : ''),
            'ar' => 'تم إسناد أمر العمل ' . $workOrder->wo_number . ' إليك'
                . ($onHold ? '. وهو متوقف مؤقتًا حتى يستأنفه المشرف.' : ''),
        ];
    }

    public static function pendingReview(WorkOrder $workOrder, ?int $actorId = null): void
    {
        self::send(
            self::departmentSupervisors($workOrder),
            $workOrder,
            ['en' => 'Work order waiting for review', 'ar' => 'أمر عمل في انتظار المراجعة'],
            [
                'en' => 'Work order ' . $workOrder->wo_number . ' is finished and waiting for your review.',
                'ar' => 'أمر العمل ' . $workOrder->wo_number . ' انتهى وفي انتظار مراجعتك.',
            ],
            $actorId,
        );
    }

    public static function technicianRemoved(WorkOrder $workOrder, ?int $oldTechnicianId, ?int $actorId = null): void
    {
        if ($oldTechnicianId === null || (int) $oldTechnicianId === (int) $workOrder->assigned_to) {
            return;
        }

        self::send(
            self::users([$oldTechnicianId]),
            $workOrder,
            ['en' => 'Work order moved to another technician', 'ar' => 'تم نقل أمر العمل لفني آخر'],
            [
                'en' => 'Work order ' . $workOrder->wo_number . ' is no longer assigned to you.',
                'ar' => 'أمر العمل ' . $workOrder->wo_number . ' لم يعد مسندًا إليك.',
            ],
            $actorId,
        );
    }

    /**
     * CC-25: a request came from another department: the new one's supervisors and company
     * admins hear, as they do for a new request.
     */
    public static function movedToDepartment(WorkOrder $workOrder, ?int $actorId = null): void
    {
        if ($workOrder->site_id === null || $workOrder->department_id === null) {
            return;
        }

        self::send(
            SiteNotificationRecipients::queryForSiteAndDepartment((int) $workOrder->site_id, (int) $workOrder->department_id)
                ->whereHas('roles', fn ($r) => $r->whereIn('name', [UserRoleEnum::SUPERVISOR, UserRoleEnum::ADMIN]))
                ->get(),
            $workOrder,
            ['en' => 'Request moved to your department', 'ar' => 'تم نقل طلب إلى قسمك'],
            [
                'en' => 'Request ' . $workOrder->wo_number . ' was moved to your department and is waiting for a technician.',
                'ar' => 'تم نقل الطلب ' . $workOrder->wo_number . ' إلى قسمك وهو في انتظار تكليف فني.',
            ],
            $actorId,
        );
    }

    public static function sentBack(WorkOrder $workOrder, string $remarks, ?int $actorId = null): void
    {
        self::send(
            self::users([$workOrder->assigned_to]),
            $workOrder,
            ['en' => 'Work order sent back to you', 'ar' => 'تم إرجاع أمر العمل إليك'],
            [
                'en' => 'Work order ' . $workOrder->wo_number . ' was sent back: ' . $remarks,
                'ar' => 'تم إرجاع أمر العمل ' . $workOrder->wo_number . ': ' . $remarks,
            ],
            $actorId,
        );
    }

    /**
     * The reason in brackets. A PPM's hold keeps its fixed reason in English, so the Arabic notice looks it up.
     *
     * @return array{en: string, ar: string}
     */
    private static function reasonIn(?string $reason): array
    {
        $reason = trim((string) $reason);
        if ($reason === '') {
            return ['en' => '', 'ar' => ''];
        }
        $fixed = array_search($reason, PpmHoldReasonEnum::labels(), true);

        return ['en' => " ($reason)", 'ar' => ' (' . ($fixed === false ? $reason : PpmHoldReasonEnum::label($fixed)['ar']) . ')'];
    }

    public static function onHold(WorkOrder $workOrder, ?string $reason = null, ?int $actorId = null): void
    {
        $reasonText = self::reasonIn($reason);

        self::send(
            self::requesters($workOrder),
            $workOrder,
            ['en' => 'Your request is on hold', 'ar' => 'طلبك متوقف مؤقتًا'],
            [
                'en' => 'Work order ' . $workOrder->wo_number . ' is on hold' . $reasonText['en'] . '.',
                'ar' => 'أمر العمل ' . $workOrder->wo_number . ' متوقف مؤقتًا' . $reasonText['ar'] . '.',
            ],
            $actorId,
        );
    }

    /**
     * CC-24: a corrective work order is on hold and its technician can't resume it, so the
     * supervisors of its department hear. (A PPM's supervisors hear through its hold notices.)
     */
    public static function onHoldNeedsResume(WorkOrder $workOrder, ?string $reason = null, ?int $actorId = null): void
    {
        $reasonText = self::reasonIn($reason);

        self::send(
            self::departmentSupervisors($workOrder),
            $workOrder,
            ['en' => 'Work is on hold', 'ar' => 'عمل متوقف مؤقتًا'],
            [
                'en' => 'Work order ' . $workOrder->wo_number . ' is on hold' . $reasonText['en'] . '. Resume it when the work can go on.',
                'ar' => 'أمر العمل ' . $workOrder->wo_number . ' متوقف مؤقتًا' . $reasonText['ar'] . '. قم باستئنافه عندما يمكن متابعة العمل.',
            ],
            $actorId,
        );
    }

    /**
     * CC-24: work on hold was resumed: its technician can go on.
     */
    public static function resumed(WorkOrder $workOrder, ?int $actorId = null): void
    {
        self::send(
            self::users([$workOrder->assigned_to]),
            $workOrder,
            ['en' => 'Work was resumed', 'ar' => 'تم استئناف العمل'],
            [
                'en' => 'Work order ' . $workOrder->wo_number . ' is no longer on hold. You can go on with it.',
                'ar' => 'أمر العمل ' . $workOrder->wo_number . ' لم يعد متوقفًا. يمكنك متابعة العمل عليه.',
            ],
            $actorId,
        );
    }

    /**
     * A PPM was put on hold for a reason other than a spare part: its time keeps running
     * until a supervisor of its department approves the hold.
     */
    public static function ppmHoldNeedsDecision(WorkOrder $workOrder, string $reasonEn, string $reasonAr, ?int $actorId = null): void
    {
        self::send(
            self::departmentSupervisors($workOrder),
            $workOrder,
            ['en' => 'A PPM hold needs your approval', 'ar' => 'إيقاف PPM مؤقت بانتظار موافقتك'],
            [
                'en' => 'PPM ' . $workOrder->wo_number . ' was put on hold (' . $reasonEn . '). Its time keeps running until you approve; then it stops from when the hold was asked for.',
                'ar' => 'تم إيقاف الـ PPM ' . $workOrder->wo_number . ' مؤقتًا (' . $reasonAr . '). يستمر احتساب الوقت حتى موافقتك، ثم يتوقف من وقت طلب الإيقاف.',
            ],
            $actorId,
        );
    }

    /**
     * A PPM was put on hold for a spare part: its time stopped with no approval, so the
     * supervisors of its department hear, and may reject it.
     */
    public static function ppmHoldStoppedTime(WorkOrder $workOrder, ?\DateTimeInterface $until, ?int $actorId = null): void
    {
        $date = $until?->format('Y-m-d H:i') ?? '-';

        self::send(
            self::departmentSupervisors($workOrder),
            $workOrder,
            ['en' => 'A PPM is waiting for a spare part', 'ar' => 'PPM في انتظار قطعة غيار'],
            [
                'en' => 'PPM ' . $workOrder->wo_number . ' is on hold for a spare part until ' . $date . '. Its time is stopped. You can reject the hold.',
                'ar' => 'الـ PPM ' . $workOrder->wo_number . ' متوقف في انتظار قطعة غيار حتى ' . $date . '. تم إيقاف احتساب الوقت، ويمكنك رفض الإيقاف.',
            ],
            $actorId,
        );
    }

    public static function ppmHoldDecided(WorkOrder $workOrder, bool $approved, ?string $note = null, ?int $actorId = null): void
    {
        $noteText = $note !== null && trim($note) !== '' ? ': ' . trim($note) : '';

        self::send(
            self::users([$workOrder->assigned_to]),
            $workOrder,
            $approved
                ? ['en' => 'Your hold was approved', 'ar' => 'تمت الموافقة على الإيقاف المؤقت']
                : ['en' => 'Your hold was rejected', 'ar' => 'تم رفض الإيقاف المؤقت'],
            $approved
                ? [
                    'en' => 'The hold on PPM ' . $workOrder->wo_number . ' was approved. Its time is stopped' . $noteText . '.',
                    'ar' => 'تمت الموافقة على إيقاف الـ PPM ' . $workOrder->wo_number . '. تم إيقاف احتساب الوقت' . $noteText . '.',
                ]
                : [
                    'en' => 'The hold on PPM ' . $workOrder->wo_number . ' was rejected and its time counts as if it had not stopped' . $noteText . '.',
                    'ar' => 'تم رفض إيقاف الـ PPM ' . $workOrder->wo_number . ' ويُحتسب الوقت كأنه لم يتوقف' . $noteText . '.',
                ],
            $actorId,
        );
    }

    public static function ppmHoldExtensionRequested(WorkOrder $workOrder, \DateTimeInterface $until, ?string $note = null, ?int $actorId = null): void
    {
        $noteText = $note !== null && trim($note) !== '' ? ' (' . trim($note) . ')' : '';
        $date = $until->format('Y-m-d H:i');

        self::send(
            self::departmentSupervisors($workOrder),
            $workOrder,
            ['en' => 'More hold time is asked for', 'ar' => 'طلب مدة إيقاف إضافية'],
            [
                'en' => 'More hold time is asked for on PPM ' . $workOrder->wo_number . ', until ' . $date . $noteText . '.',
                'ar' => 'مطلوب مدة إيقاف إضافية للـ PPM ' . $workOrder->wo_number . ' حتى ' . $date . $noteText . '.',
            ],
            $actorId,
        );
    }

    public static function ppmHoldExtensionDecided(WorkOrder $workOrder, bool $approved, ?string $note = null, ?int $actorId = null): void
    {
        $noteText = $note !== null && trim($note) !== '' ? ': ' . trim($note) : '';

        self::send(
            self::users([$workOrder->assigned_to]),
            $workOrder,
            $approved
                ? ['en' => 'More hold time was approved', 'ar' => 'تمت الموافقة على مدة الإيقاف الإضافية']
                : ['en' => 'More hold time was rejected', 'ar' => 'تم رفض مدة الإيقاف الإضافية'],
            [
                'en' => 'PPM ' . $workOrder->wo_number . ($approved ? ': the longer hold was approved' : ': the longer hold was rejected') . $noteText . '.',
                'ar' => 'الـ PPM ' . $workOrder->wo_number . ($approved ? ': تمت الموافقة على تمديد الإيقاف' : ': تم رفض تمديد الإيقاف') . $noteText . '.',
            ],
            $actorId,
        );
    }

    /**
     * The expected hold time passed: the PPM's time counts again.
     */
    public static function ppmHoldLapsed(WorkOrder $workOrder): void
    {
        self::send(
            self::users([$workOrder->assigned_to])->concat(self::departmentSupervisors($workOrder)),
            $workOrder,
            ['en' => 'A PPM hold time passed', 'ar' => 'انتهت مدة إيقاف PPM'],
            [
                'en' => 'The expected hold time on PPM ' . $workOrder->wo_number . ' passed. Its time counts again until more time is approved.',
                'ar' => 'انتهت مدة الإيقاف المتوقعة للـ PPM ' . $workOrder->wo_number . '. عاد احتساب الوقت حتى تتم الموافقة على مدة إضافية.',
            ],
            User::systemAccountId(),
        );
    }

    public static function closed(WorkOrder $workOrder, ?int $actorId = null): void
    {
        self::send(
            self::requesters($workOrder),
            $workOrder,
            ['en' => 'Your request is closed', 'ar' => 'تم إغلاق طلبك'],
            [
                'en' => 'Work order ' . $workOrder->wo_number . ' is done and closed.',
                'ar' => 'أمر العمل ' . $workOrder->wo_number . ' تم وأُغلق.',
            ],
            $actorId,
        );
    }

    public static function sparePartsRequested(WorkOrder $workOrder, WorkOrderPart $request, ?int $actorId = null): void
    {
        self::send(
            self::departmentSupervisors($workOrder),
            $workOrder,
            ['en' => 'Spare parts requested', 'ar' => 'طلب قطع غيار'],
            [
                'en' => 'Spare parts were requested for work order ' . $workOrder->wo_number . ': ' . $request->part_name . ' x' . $request->quantity . '.',
                'ar' => 'تم طلب قطع غيار لأمر العمل ' . $workOrder->wo_number . ': ' . $request->part_name . ' ×' . $request->quantity . '.',
            ],
            $actorId,
        );

        $workOrder->loadMissing('site.company');
        $procurementEmail = $workOrder->site?->company?->procurement_email;
        if (is_string($procurementEmail) && trim($procurementEmail) !== '') {
            Mail::to(trim($procurementEmail))->queue(new SparePartsRequestMail($workOrder, $request));
        }
    }

    /**
     * P1-35 (FRM-19): the response or resolution deadline passed. Sent once per breach by the
     * scheduled SLA check, to the assigned technician and the department's supervisors.
     *
     * @param  'response'|'resolution'  $target
     */
    public static function slaBreached(WorkOrder $workOrder, string $target): void
    {
        $receivers = self::users([$workOrder->assigned_to])->concat(self::departmentSupervisors($workOrder));

        [$title, $content] = $target === 'response'
            ? [
                ['en' => 'Response time missed', 'ar' => 'تم تجاوز وقت الاستجابة'],
                [
                    'en' => 'Work order ' . $workOrder->wo_number . ' passed its response deadline with no response.',
                    'ar' => 'أمر العمل ' . $workOrder->wo_number . ' تجاوز موعد الاستجابة بدون استجابة.',
                ],
            ]
            : [
                ['en' => 'Resolution time missed', 'ar' => 'تم تجاوز وقت الحل'],
                [
                    'en' => 'Work order ' . $workOrder->wo_number . ' passed its resolution deadline and is not finished.',
                    'ar' => 'أمر العمل ' . $workOrder->wo_number . ' تجاوز موعد الحل ولم ينتهِ.',
                ],
            ];

        self::send($receivers, $workOrder, $title, $content, null, NotificationSettings::KIND_SLA_BREACH);
    }

    /**
     * The supervisors who may see this work order's department at its site (P1-32 rule).
     *
     * @return Collection<int, User>
     */
    public static function departmentSupervisors(WorkOrder $workOrder): Collection
    {
        if ($workOrder->site_id === null) {
            return collect();
        }

        return SiteNotificationRecipients::queryForSiteAndDepartment((int) $workOrder->site_id, $workOrder->department_id !== null ? (int) $workOrder->department_id : null)
            ->whereHas('roles', fn ($r) => $r->where('name', UserRoleEnum::SUPERVISOR))
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    public static function requesters(WorkOrder $workOrder): Collection
    {
        return self::users([$workOrder->reported_by, $workOrder->created_by]);
    }

    /**
     * @param  array<int, int|string|null>  $ids
     * @return Collection<int, User>
     */
    private static function users(array $ids): Collection
    {
        $ids = array_values(array_unique(array_filter(array_map(
            fn ($id) => $id !== null ? (int) $id : null,
            $ids,
        ))));

        return $ids === [] ? collect() : User::query()->whereIn('id', $ids)->get();
    }

    /**
     * @param  iterable<User>  $receivers
     * @param  array{en: string, ar: string}  $title
     * @param  array{en: string, ar: string}  $content
     */
    private static function send(iterable $receivers, WorkOrder $workOrder, array $title, array $content, ?int $actorId, ?string $kind = null): void
    {
        $actorId ??= Auth::id();
        $sender = ($actorId !== null ? User::query()->find($actorId) : null)
            ?? User::query()->find(User::systemAccountId());

        $seen = [];
        foreach ($receivers as $receiver) {
            if (isset($seen[$receiver->id])) {
                continue;
            }
            $seen[$receiver->id] = true;

            if ($receiver->is_system
                || (int) $receiver->status !== UserStatusEnum::ACTIVE
                || ($actorId !== null && (int) $receiver->id === (int) $actorId)) {
                continue;
            }

            event(new NotificationEvent(
                receiver: $receiver,
                sender: $sender,
                title: $title,
                content: $content,
                reference: $workOrder,
                kind: $kind,
            ));
        }
    }
}
