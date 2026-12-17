<?php

namespace App\Jobs;

use App\Jobs\Concerns\SendsSiteSummaries;
use App\Support\NotificationSettings;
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
    use SendsSiteSummaries;
    use SerializesModels;

    protected function settingKey(): string
    {
        return 'weekly_report';
    }

    protected function notificationKind(): string
    {
        return NotificationSettings::KIND_WEEKLY_REPORT;
    }

    protected function viewName(): string
    {
        return 'emails.notifications.weekly_report';
    }

    protected function titles(): array
    {
        return ['en' => 'Weekly report', 'ar' => 'التقرير الأسبوعي'];
    }

    /**
     * Previous calendar week (Mon..Sun) in server time.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function window(): array
    {
        return [now()->startOfWeek()->subWeek()->startOfDay(), now()->startOfWeek()->subSecond()->endOfDay()];
    }
}
