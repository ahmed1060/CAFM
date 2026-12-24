<?php

namespace App\Console\Commands;

use App\Enums\WorkOrderStatusEnum;
use App\Models\Site;
use App\Models\WorkOrder;
use App\Services\NotificationSettingsService;
use App\Support\WorkOrderNotifier;
use Illuminate\Console\Command;

/**
 * P1-35 (FRM-19): the sender behind the "SLA breach alerts" setting. Runs every 5 minutes.
 *
 * An open work order whose response deadline passed with no response, or whose resolution
 * deadline passed before it was finished, alerts its technician and the department's
 * supervisors once. Work on hold (SLA frozen) and work at archived sites is skipped. A site
 * with the setting off is still marked as alerted, so turning it on later doesn't replay old
 * breaches. When a deadline moves (hold, resume, priority change), it can be alerted again.
 */
class AlertSlaBreaches extends Command
{
    protected $signature = 'sla:alert-breaches';

    protected $description = 'Alert technicians and supervisors once when a work order misses its SLA';

    /** @var array<int, bool> */
    private array $alertsOnBySite = [];

    public function handle(NotificationSettingsService $settings): int
    {
        $sent = 0;
        foreach (['response', 'resolution'] as $target) {
            $sent += $this->alertBreaches($target, $settings);
        }

        $this->info("SLA breach alerts sent: {$sent}");

        return self::SUCCESS;
    }

    /**
     * @param  'response'|'resolution'  $target
     */
    private function alertBreaches(string $target, NotificationSettingsService $settings): int
    {
        $deadline = "target_{$target}_at";
        $doneAt = $target === 'response' ? 'responded_at' : 'completed_at';
        $notifiedAt = "sla_{$target}_breach_notified_at";
        $now = now();
        $sent = 0;

        WorkOrder::query()
            ->whereHas('site')
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            // On hold is quiet, except a PPM hold that doesn't stop the time (CC-23: it waits for
            // approval, or its expected end passed).
            ->where(fn ($q) => $q
                ->where('status', '!=', WorkOrderStatusEnum::ON_HOLD)
                ->orWhereHas('ppmHolds', fn ($hold) => $hold->whereNull('ended_at')))
            ->whereNull('on_hold_started_at')
            ->whereNull($doneAt)
            ->whereNotNull($deadline)
            ->where($deadline, '<', $now)
            ->whereNull($notifiedAt)
            ->chunkById(200, function ($workOrders) use ($target, $notifiedAt, $now, $settings, &$sent) {
                foreach ($workOrders as $workOrder) {
                    // Claim the alert first, so two runs never send it twice.
                    $claimed = WorkOrder::query()
                        ->whereKey($workOrder->id)
                        ->whereNull($notifiedAt)
                        ->update([$notifiedAt => $now]);
                    if ($claimed === 0 || ! $this->alertsOn((int) $workOrder->site_id, $settings)) {
                        continue;
                    }

                    WorkOrderNotifier::slaBreached($workOrder, $target);
                    $sent++;
                }
            });

        return $sent;
    }

    private function alertsOn(int $siteId, NotificationSettingsService $settings): bool
    {
        if (! array_key_exists($siteId, $this->alertsOnBySite)) {
            $site = Site::query()->with('company')->find($siteId);
            $this->alertsOnBySite[$siteId] = (bool) ($settings->resolveForSite($site, $site?->company)['sla_breach_alerts'] ?? true);
        }

        return $this->alertsOnBySite[$siteId];
    }
}
