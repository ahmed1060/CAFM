<?php

namespace App\Jobs;

use App\Enums\UserRoleEnum;
use App\Events\NotificationEvent;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\NotificationSettings;
use App\Support\SiteNotificationRecipients;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendWeeklyReportNotifications implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(): void
    {
        [$start, $end] = $this->weeklyWindow();

        Site::query()
            ->whereNotNull('notification_settings')
            ->where('notification_settings->weekly_report', true)
            ->select(['id', 'company_id', 'name'])
            ->chunkById(200, function ($sites) use ($start, $end) {
                foreach ($sites as $site) {
                    $this->sendForSite($site, $start, $end);
                }
            });
    }

    private function sendForSite(Site $site, Carbon $start, Carbon $end): void
    {
        $receivers = SiteNotificationRecipients::queryForSite((int) $site->id)
            ->whereHas('roles', fn ($r) => $r->whereIn('name', [
                UserRoleEnum::ADMIN,
                UserRoleEnum::SUPERVISOR,
                UserRoleEnum::SITE_MANAGER,
            ]))
            ->get();

        if ($receivers->isEmpty()) {
            return;
        }

        $kpis = $this->kpisForSite((int) $site->id, $start, $end);

        $title = [
            'en' => 'Weekly report',
            'ar' => 'التقرير الأسبوعي',
        ];

        $siteNameEn = $site->getTranslation('name', 'en') ?: ('#' . $site->id);
        $siteNameAr = $site->getTranslation('name', 'ar') ?: $siteNameEn;

        $content = [
            'en' => view('emails.notifications.weekly_report', [
                'lang' => 'en',
                'title' => $title['en'],
                'labels' => [
                    'site' => 'Site',
                    'period' => 'Period',
                    'total_requests' => 'Total requests',
                    'completion_rate' => 'Completion rate',
                    'avg_response_time' => 'Avg response time',
                    'sla_compliance' => 'SLA compliance',
                    'minutes' => 'min',
                ],
                'site_name' => $siteNameEn,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'kpis' => $kpis,
            ])->render(),
            'ar' => view('emails.notifications.weekly_report', [
                'lang' => 'ar',
                'title' => $title['ar'],
                'labels' => [
                    'site' => 'الموقع',
                    'period' => 'الفترة',
                    'total_requests' => 'إجمالي الطلبات',
                    'completion_rate' => 'نسبة الإكمال',
                    'avg_response_time' => 'متوسط وقت الاستجابة',
                    'sla_compliance' => 'الالتزام بـ SLA',
                    'minutes' => 'دقيقة',
                ],
                'site_name' => $siteNameAr,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'kpis' => $kpis,
            ])->render(),
        ];

        /** @var User $systemSender */
        $systemSender = $receivers->first();

        foreach ($receivers as $receiver) {
            event(new NotificationEvent(
                receiver: $receiver,
                sender: $systemSender,
                title: $title,
                content: $content,
                reference: $site,
                sendEmail: true,
                kind: NotificationSettings::KIND_WEEKLY_REPORT,
            ));
        }
    }

    /**
     * @return array{total_requests: int, completion_rate: int, avg_response_time_minutes: int, sla_compliance_percent: int}
     */
    private function kpisForSite(int $siteId, Carbon $start, Carbon $end): array
    {
        $base = WorkOrder::query()->where('site_id', $siteId);

        $createdInPeriod = (clone $base)->whereBetween('created_at', [$start, $end]);
        $completedInPeriod = (clone $base)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$start, $end]);

        $total = (clone $createdInPeriod)->count();
        $completed = (clone $completedInPeriod)->count();
        $completionRate = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        $avgResponseMinutes = (clone $createdInPeriod)
            ->whereNotNull('responded_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, responded_at)) as avg_minutes')
            ->value('avg_minutes');
        $avgResponseMinutes = $avgResponseMinutes !== null ? (int) round((float) $avgResponseMinutes) : 0;

        // P1-29 (INT-10): work with no SLA is not "on time"; it is counted apart as no_sla_count.
        $slaTotal = (clone $completedInPeriod)->whereNotNull('target_resolution_at')->count();
        $slaCompliant = (clone $completedInPeriod)
            ->whereNotNull('target_resolution_at')
            ->whereColumn('completed_at', '<=', 'target_resolution_at')
            ->count();
        $slaCompliancePercent = $slaTotal > 0 ? (int) round(($slaCompliant / $slaTotal) * 100) : 0;
        $noSlaCount = (clone $completedInPeriod)->whereNull('target_resolution_at')->count();

        return [
            'total_requests' => $total,
            'completion_rate' => $completionRate,
            'avg_response_time_minutes' => $avgResponseMinutes,
            'sla_compliance_percent' => $slaCompliancePercent,
            'no_sla_count' => $noSlaCount,
        ];
    }

    /**
     * Previous calendar week (Mon..Sun) in server time.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function weeklyWindow(): array
    {
        $start = now()->startOfWeek()->subWeek()->startOfDay();
        $end = now()->startOfWeek()->subSecond()->endOfDay();

        return [$start, $end];
    }
}
