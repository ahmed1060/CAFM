<?php

namespace App\Jobs\Concerns;

use App\Enums\UserRoleEnum;
use App\Events\NotificationEvent;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\SiteNotificationRecipients;
use App\Support\WorkOrderVisibility;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Daily summary and weekly report, one site at a time.
 *
 * P1-35 (FRM-15, D4): each receiver gets the figures they could see in the app. Company admins
 * and supervisors get their own departments only; site managers get the whole site. A receiver
 * with no department of their own gets nothing (they could not open any of it). The sender is
 * the hidden System account, not one of the receivers.
 */
trait SendsSiteSummaries
{
    /** Site setting that turns this summary on. */
    abstract protected function settingKey(): string;

    abstract protected function notificationKind(): string;

    abstract protected function viewName(): string;

    /** @return array{en: string, ar: string} */
    abstract protected function titles(): array;

    /** @return array{0: Carbon, 1: Carbon} */
    abstract protected function window(): array;

    /**
     * P1-37 (BE-13): a retry must not send a site's summary twice, so each site that went out is
     * marked for its period (scheduled_summary_sends) and skipped from then on.
     */
    public function handle(): void
    {
        [$start, $end] = $this->window();
        $kind = $this->notificationKind();
        $periodStart = $start->toDateString();

        Site::query()
            ->whereNotNull('notification_settings')
            ->where('notification_settings->' . $this->settingKey(), true)
            ->select(['id', 'company_id', 'name'])
            ->chunkById(200, function ($sites) use ($start, $end, $kind, $periodStart) {
                $alreadySent = DB::table('scheduled_summary_sends')
                    ->where('kind', $kind)
                    ->where('period_start', $periodStart)
                    ->whereIn('site_id', $sites->pluck('id'))
                    ->pluck('site_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                foreach ($sites as $site) {
                    if (in_array((int) $site->id, $alreadySent, true)) {
                        continue;
                    }

                    $this->sendForSite($site, $start, $end);

                    DB::table('scheduled_summary_sends')->insertOrIgnore([
                        'kind' => $kind,
                        'site_id' => $site->id,
                        'period_start' => $periodStart,
                        'sent_at' => now(),
                    ]);
                }
            });
    }

    /** One run per summary kind at a time (ShouldBeUnique). */
    public function uniqueId(): string
    {
        return $this->notificationKind();
    }

    private function sendForSite(Site $site, Carbon $start, Carbon $end): void
    {
        $receivers = SiteNotificationRecipients::queryForSite((int) $site->id)
            ->whereHas('roles', fn ($r) => $r->whereIn('name', [
                UserRoleEnum::ADMIN,
                UserRoleEnum::SUPERVISOR,
                UserRoleEnum::SITE_MANAGER,
            ]))
            ->with(['roles', 'assignedDepartments'])
            ->get();

        if ($receivers->isEmpty()) {
            return;
        }

        $sender = User::query()->find(User::systemAccountId());
        $siteNameEn = $site->getTranslation('name', 'en') ?: ('#' . $site->id);
        $siteNameAr = $site->getTranslation('name', 'ar') ?: $siteNameEn;
        $contentByScope = [];

        foreach ($receivers as $receiver) {
            $departmentIds = null;
            if (WorkOrderVisibility::mustScopeByDepartment($receiver)) {
                $departmentIds = $receiver->getAssignedDepartmentIds();
                sort($departmentIds);
                if ($departmentIds === []) {
                    continue;
                }
            }

            $scopeKey = $departmentIds === null ? 'site' : implode(',', $departmentIds);
            $contentByScope[$scopeKey] ??= $this->content(
                $this->kpis((int) $site->id, $departmentIds, $start, $end),
                $siteNameEn,
                $siteNameAr,
                $start,
                $end,
            );

            event(new NotificationEvent(
                receiver: $receiver,
                sender: $sender,
                title: $this->titles(),
                content: $contentByScope[$scopeKey],
                reference: $site,
                sendEmail: true,
                kind: $this->notificationKind(),
            ));
        }
    }

    /**
     * @param  array<string, int>  $kpis
     * @return array{en: string, ar: string}
     */
    private function content(array $kpis, string $siteNameEn, string $siteNameAr, Carbon $start, Carbon $end): array
    {
        $titles = $this->titles();
        $labels = [
            'en' => [
                'site' => 'Site',
                'period' => 'Period',
                'total_requests' => 'Total requests',
                'completion_rate' => 'Completion rate',
                'avg_response_time' => 'Avg response time',
                'sla_compliance' => 'SLA compliance',
                'minutes' => 'min',
            ],
            'ar' => [
                'site' => 'الموقع',
                'period' => 'الفترة',
                'total_requests' => 'إجمالي الطلبات',
                'completion_rate' => 'نسبة الإكمال',
                'avg_response_time' => 'متوسط وقت الاستجابة',
                'sla_compliance' => 'الالتزام بـ SLA',
                'minutes' => 'دقيقة',
            ],
        ];

        $render = fn (string $lang, string $siteName) => view($this->viewName(), [
            'lang' => $lang,
            'title' => $titles[$lang],
            'labels' => $labels[$lang],
            'site_name' => $siteName,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'kpis' => $kpis,
        ])->render();

        return ['en' => $render('en', $siteNameEn), 'ar' => $render('ar', $siteNameAr)];
    }

    /**
     * @param  list<int>|null  $departmentIds  null means the whole site
     * @return array{total_requests: int, completion_rate: int, avg_response_time_minutes: int, sla_compliance_percent: int, no_sla_count: int}
     */
    private function kpis(int $siteId, ?array $departmentIds, Carbon $start, Carbon $end): array
    {
        /** @var Builder<WorkOrder> $base */
        $base = WorkOrder::query()->where('site_id', $siteId);
        if ($departmentIds !== null) {
            $base->whereIn('department_id', $departmentIds);
        }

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
}
