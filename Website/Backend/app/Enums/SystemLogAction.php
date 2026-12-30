<?php

namespace App\Enums;

/**
 * Action keys stored on system_logs.action (stable API for clients and lang files).
 */
class SystemLogAction
{
    public const NOTIFICATION_CREATED = 'notification_created';

    public const ASSET_CREATED = 'asset_created';

    public const ASSET_UPDATED = 'asset_updated';

    public const ASSET_DELETED = 'asset_deleted';

    public const ASSET_IMPORT_BATCH = 'asset_import_batch';

    public const SITE_IMPORT_BATCH = 'site_import_batch';

    public const SITE_ARCHIVED = 'site_archived';

    public const SITE_RESTORED = 'site_restored';

    public const SITE_DELETED = 'site_deleted';

    /** CC-37 */
    public const USER_SIGN_IN_UNLOCKED = 'user_sign_in_unlocked';

    public const WORK_ORDER_CREATED = 'work_order_created';

    public const WORK_ORDER_UPDATED = 'work_order_updated';

    public const WORK_ORDER_DELETED = 'work_order_deleted';

    public const WORK_ORDER_ASSIGNED = 'work_order_assigned';

    public const WORK_ORDER_REASSIGNED = 'work_order_reassigned';

    public const WORK_ORDER_REASSIGNED_SAME = 'work_order_reassigned_same';

    public const WORK_ORDER_RESPONDING = 'work_order_responding';

    public const WORK_ORDER_STARTED = 'work_order_started';

    public const WORK_ORDER_QR_PROGRESS = 'work_order_qr_progress';

    public const WORK_ORDER_COMPLETED = 'work_order_completed';

    public const WORK_ORDER_PENDING_REVIEW = 'work_order_pending_review';

    public const WORK_ORDER_ON_HOLD = 'work_order_on_hold';

    public const WORK_ORDER_RESUMED = 'work_order_resumed';

    public const WORK_ORDER_CLOSED = 'work_order_closed';

    public const WORK_ORDER_OPEN_PPM_COMPLETED = 'work_order_open_ppm_completed';

    public const WORK_ORDER_OPEN_PPM_ON_HOLD = 'work_order_open_ppm_on_hold';

    public const WORK_ORDER_OPEN_PPM_RESUMED = 'work_order_open_ppm_resumed';

    /** CC-23: a supervisor approved or rejected a PPM hold, or its expected time passed. */
    public const WORK_ORDER_PPM_HOLD_APPROVED = 'work_order_ppm_hold_approved';

    public const WORK_ORDER_PPM_HOLD_REJECTED = 'work_order_ppm_hold_rejected';

    public const WORK_ORDER_PPM_HOLD_LAPSED = 'work_order_ppm_hold_lapsed';

    public const WORK_ORDER_PPM_HOLD_EXTENSION_REQUESTED = 'work_order_ppm_hold_extension_requested';

    public const WORK_ORDER_PPM_HOLD_EXTENSION_APPROVED = 'work_order_ppm_hold_extension_approved';

    public const WORK_ORDER_PPM_HOLD_EXTENSION_REJECTED = 'work_order_ppm_hold_extension_rejected';

    public const WORK_ORDER_SPARE_PARTS_REQUESTED = 'work_order_spare_parts_requested';

    public const WORK_ORDER_SLA_FROZEN = 'work_order_sla_frozen';

    public const WORK_ORDER_SLA_RESUMED = 'work_order_sla_resumed';

    public const WORK_ORDER_PROCUREMENT_NOTIFICATION_SENT = 'work_order_procurement_notification_sent';

    public const WORK_ORDER_SPARE_PARTS_DELIVERED = 'work_order_spare_parts_delivered';

    /** V7 S3: a spare part added to a work order, and each change of its status. */
    public const WORK_ORDER_PART_ADDED = 'work_order_part_added';

    public const WORK_ORDER_PART_STATUS_CHANGED = 'work_order_part_status_changed';

    /** V7 S4: a finished PPM started a machine's next running-hours / calendar count. */
    public const PPM_MACHINE_COUNT_RESTARTED = 'ppm_machine_count_restarted';

    public const WORK_ORDER_PHOTOS_ATTACHED = 'work_order_photos_attached';

    public const WORK_ORDER_TASKS_UPDATED = 'work_order_tasks_updated';

    public const WORK_ORDER_TASK_COMPLETED = 'work_order_task_completed';

    public const WORK_ORDER_TASK_UNCOMPLETED = 'work_order_task_uncompleted';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::NOTIFICATION_CREATED,
            self::ASSET_CREATED,
            self::ASSET_UPDATED,
            self::ASSET_DELETED,
            self::ASSET_IMPORT_BATCH,
            self::SITE_IMPORT_BATCH,
            self::SITE_ARCHIVED,
            self::SITE_RESTORED,
            self::SITE_DELETED,
            self::USER_SIGN_IN_UNLOCKED,
            self::WORK_ORDER_CREATED,
            self::WORK_ORDER_UPDATED,
            self::WORK_ORDER_DELETED,
            self::WORK_ORDER_ASSIGNED,
            self::WORK_ORDER_REASSIGNED,
            self::WORK_ORDER_REASSIGNED_SAME,
            self::WORK_ORDER_RESPONDING,
            self::WORK_ORDER_STARTED,
            self::WORK_ORDER_QR_PROGRESS,
            self::WORK_ORDER_COMPLETED,
            self::WORK_ORDER_PENDING_REVIEW,
            self::WORK_ORDER_ON_HOLD,
            self::WORK_ORDER_RESUMED,
            self::WORK_ORDER_CLOSED,
            self::WORK_ORDER_OPEN_PPM_COMPLETED,
            self::WORK_ORDER_OPEN_PPM_ON_HOLD,
            self::WORK_ORDER_OPEN_PPM_RESUMED,
            self::WORK_ORDER_PPM_HOLD_APPROVED,
            self::WORK_ORDER_PPM_HOLD_REJECTED,
            self::WORK_ORDER_PPM_HOLD_LAPSED,
            self::WORK_ORDER_PPM_HOLD_EXTENSION_REQUESTED,
            self::WORK_ORDER_PPM_HOLD_EXTENSION_APPROVED,
            self::WORK_ORDER_PPM_HOLD_EXTENSION_REJECTED,
            self::WORK_ORDER_SPARE_PARTS_REQUESTED,
            self::WORK_ORDER_SLA_FROZEN,
            self::WORK_ORDER_SLA_RESUMED,
            self::WORK_ORDER_PROCUREMENT_NOTIFICATION_SENT,
            self::WORK_ORDER_SPARE_PARTS_DELIVERED,
            self::WORK_ORDER_PART_ADDED,
            self::WORK_ORDER_PART_STATUS_CHANGED,
            self::PPM_MACHINE_COUNT_RESTARTED,
            self::WORK_ORDER_PHOTOS_ATTACHED,
            self::WORK_ORDER_TASKS_UPDATED,
            self::WORK_ORDER_TASK_COMPLETED,
            self::WORK_ORDER_TASK_UNCOMPLETED,
        ];
    }
}
