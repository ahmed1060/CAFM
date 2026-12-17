<?php

namespace App\Listeners;

use App\Enums\NotificationChannelsEnum;
use App\Enums\NotificationReferenceKindEnum;
use App\Enums\NotificationStatusEnum;
use App\Enums\SystemLogAction;
use App\Enums\WorkOrderTypeEnum;
use App\Events\NotificationEvent;
use App\Events\UserNotificationCreated;
use App\Mail\NotificationEmail;
use App\Models\Notification;
use App\Models\Site;
use App\Models\User;
use App\Services\DeviceTokenService;
use App\Services\FirebaseService;
use App\Services\NotificationService;
use App\Services\NotificationSettingsService;
use App\Services\SystemLogService;
use App\Support\NotificationSettings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationListener implements ShouldQueue
{
    use InteractsWithQueue;

    /** P1-25 (DB-06): queue the job only once the change that raised the event has committed. */
    public bool $afterCommit = true;

    /**
     * P1-37 (BE-13): one try. The notification row is written first, so a retry would show it
     * twice; a failed push or e-mail is logged instead (see the catch in handle()).
     */
    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(
        private NotificationService $notificationService,
        private DeviceTokenService $deviceTokenService,
        private NotificationSettingsService $notificationSettingsService,
        private SystemLogService $systemLogService,
    ) {
    }

    public function handle(NotificationEvent $event): void
    {
        try {
            $channels = [];
            $deliveryStatuses = [];

            $title = $this->normalizeTranslations($event->title);
            $content = $this->normalizeTranslations($event->content);

            $notificationData = [
                'user_id' => $event->receiver->id,
                'title' => $title,
                'content' => $content,
                'status' => NotificationStatusEnum::VISIBLE,
            ];

            if ($event->reference) {
                $notificationData['reference_id'] = $event->reference->id ?? null;
                $notificationData['reference_type'] = $event->reference ? get_class($event->reference) : null;
                $notificationData['reference_kind'] = $this->referenceKindFromType($notificationData['reference_type'], $event->reference);
            }

            /** @var Notification $notification */
            $notification = $this->notificationService->create($notificationData);

            $channels[] = NotificationChannelsEnum::DATABASE;
            $deliveryStatuses[(string) NotificationChannelsEnum::DATABASE] = true;

            $siteIdForSettings = null;
            if (is_object($event->reference) && isset($event->reference->site_id)) {
                $siteIdForSettings = $event->reference->site_id ? (int) $event->reference->site_id : null;
            }
            if ($siteIdForSettings === null && $event->receiver->current_site_id) {
                $siteIdForSettings = (int) $event->receiver->current_site_id;
            }

            $site = $siteIdForSettings ? Site::query()->with('company')->find($siteIdForSettings) : null;
            $company = $site?->company;

            $settings = $this->notificationSettingsService->resolveForSite($site, $company);

            $kindAllows = match ($event->kind) {
                NotificationSettings::KIND_SLA_BREACH => (bool) ($settings['sla_breach_alerts'] ?? true),
                NotificationSettings::KIND_DAILY_SUMMARY => (bool) ($settings['daily_summary'] ?? true),
                NotificationSettings::KIND_WEEKLY_REPORT => (bool) ($settings['weekly_report'] ?? true),
                default => true,
            };

            $allowPush = $kindAllows && (bool) ($settings['push'] ?? true);
            $allowEmail = $kindAllows && (bool) ($settings['email'] ?? true);

            // Newest tokens first — see DeviceTokenService::getUserTokens().
            $tokens = $this->deviceTokenService->getUserTokens($event->receiver);
            // If no registered device tokens exist, fallback to the legacy single token on the user record.
            if ($tokens->isEmpty() && ! empty($event->receiver->fcm_token)) {
                $tokens = collect([(object) ['token' => $event->receiver->fcm_token]]);
            }

            if ($allowPush && $tokens->isNotEmpty()) {
                $channels[] = NotificationChannelsEnum::APP;
                $firebaseSuccess = false;

                $pushTitle = $title['en'] ?? $title['ar'] ?? '';
                $pushBody = $content['en'] ?? $content['ar'] ?? '';

                foreach ($tokens as $token) {
                    // Skip the legacy token-as-plain-object fallback (no id to delete).
                    $tokenId = $token->id ?? null;

                    $result = FirebaseService::send($pushTitle, $pushBody, $token->token);

                    if ($result['stale'] && $tokenId) {
                        // Expired, unregistered, or wrong APNS environment — prune so the
                        // next notification does not keep failing on the same bad token.
                        $this->deviceTokenService->deleteById($tokenId);

                        Log::info('Pruned stale FCM device token.', [
                            'user_id' => $event->receiver->id,
                            'device_token_id' => $tokenId,
                        ]);

                        continue;
                    }

                    if ($result['success']) {
                        $firebaseSuccess = true;
                    }
                }

                $deliveryStatuses[(string) NotificationChannelsEnum::APP] = $firebaseSuccess;
            } elseif (! $allowPush) {
                $deliveryStatuses[(string) NotificationChannelsEnum::APP] = false;
            }

            if ($allowEmail && $event->sendEmail && $event->receiver->email) {
                try {
                    Mail::to($event->receiver->email)->queue(new NotificationEmail($notification));
                    $channels[] = NotificationChannelsEnum::EMAIL;
                    $deliveryStatuses[(string) NotificationChannelsEnum::EMAIL] = true;
                } catch (\Throwable $e) {
                    Log::error('Notification email failed: ' . $e->getMessage(), [
                        'notification_id' => $notification->id,
                        'user_id' => $event->receiver->id,
                    ]);
                    $deliveryStatuses[(string) NotificationChannelsEnum::EMAIL] = false;
                }
            } elseif ($event->sendEmail) {
                $deliveryStatuses[(string) NotificationChannelsEnum::EMAIL] = false;
            }

            $this->notificationService->update($notification, [
                'notification_channels' => implode(',', $channels),
                'delivery_statuses' => $deliveryStatuses,
            ]);

            $fresh = $notification->fresh();

            $referenceMeta = null;
            if ($event->reference) {
                $referenceMeta = $this->normalizeReferenceMeta($event->reference);
            }

            $siteId = null;
            if (is_object($event->reference) && isset($event->reference->site_id)) {
                $siteId = $event->reference->site_id ? (int) $event->reference->site_id : null;
            }

            $this->systemLogService->record(
                SystemLogAction::NOTIFICATION_CREATED,
                Notification::class,
                (int) $fresh->id,
                null,
                array_merge($fresh->systemLogSnapshot(), [
                    'reference' => $referenceMeta,
                ]),
                null,
                (int) $event->sender->id,
                User::class,
                $siteId,
                null
            );

            // Scheduled reports (daily/weekly) should not be pushed to websocket feed.
            // They are handled via email/async delivery and should not interrupt live UI.
            if (! in_array($event->kind, [NotificationSettings::KIND_DAILY_SUMMARY, NotificationSettings::KIND_WEEKLY_REPORT], true)) {
                broadcast(new UserNotificationCreated($notification->fresh()));
            }
        } catch (\Throwable $e) {
            Log::error('Notification listener failed: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
        }
    }

    /**
     * @param  array{en?: string, ar?: string}|string|null  $value
     * @return array{en: string, ar: string}
     */
    private function normalizeTranslations(array|string|null $value): array
    {
        if (is_array($value)) {
            $en = isset($value['en']) && is_string($value['en']) ? $this->stripNotificationHtml($value['en']) : '';
            $ar = isset($value['ar']) && is_string($value['ar']) ? $this->stripNotificationHtml($value['ar']) : '';

            if ($en === '' && $ar !== '') {
                $en = $ar;
            }
            if ($ar === '' && $en !== '') {
                $ar = $en;
            }

            return [
                'en' => $en,
                'ar' => $ar,
            ];
        }

        $text = is_string($value) ? $this->stripNotificationHtml($value) : '';

        return [
            'en' => $text,
            'ar' => $text,
        ];
    }

    /**
     * Database, push, and in-app UIs expect plain text — strip HTML from event payloads.
     */
    private function stripNotificationHtml(string $value): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = strip_tags($value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return trim($value);
    }

    /**
     * @return array{type: string, id: int|null, label: string|null}
     */
    private function normalizeReferenceMeta(object $reference): array
    {
        $type = get_class($reference);
        $id = isset($reference->id) ? (int) $reference->id : null;

        $label = null;
        if (isset($reference->wo_number) && is_string($reference->wo_number)) {
            $label = $reference->wo_number;
        } elseif (isset($reference->serial_number) && is_string($reference->serial_number)) {
            $label = $reference->serial_number;
        }

        return [
            'type' => $type,
            'id' => $id,
            'label' => $label,
        ];
    }

    private function referenceKindFromType(?string $referenceType, ?object $reference = null): ?string
    {
        if (! $referenceType) {
            return null;
        }

        if ($referenceType === \App\Models\WorkOrder::class) {
            if ($reference instanceof \App\Models\WorkOrder) {
                return $reference->work_order_type === WorkOrderTypeEnum::PPM
                    ? NotificationReferenceKindEnum::OPEN_PPM_WORK_ORDER
                    : NotificationReferenceKindEnum::CORRECTIVE_WORK_ORDER;
            }

            return NotificationReferenceKindEnum::WORK_ORDER;
        }

        return match ($referenceType) {
            \App\Models\Asset::class => NotificationReferenceKindEnum::ASSET,
            \App\Models\Site::class => NotificationReferenceKindEnum::SITE,
            \App\Models\User::class => NotificationReferenceKindEnum::USER,
            \App\Models\Incident::class => NotificationReferenceKindEnum::INCIDENT,
            default => NotificationReferenceKindEnum::OTHER,
        };
    }
}
