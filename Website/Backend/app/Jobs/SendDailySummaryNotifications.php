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

class SendDailySummaryNotifications implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SendsSiteSummaries;
    use SerializesModels;

    protected function settingKey(): string
    {
        return 'daily_summary';
    }

    protected function notificationKind(): string
    {
        return NotificationSettings::KIND_DAILY_SUMMARY;
    }

    protected function viewName(): string
    {
        return 'emails.notifications.daily_summary';
    }

    protected function titles(): array
    {
        return ['en' => 'Daily summary', 'ar' => 'الملخص اليومي'];
    }

    /**
     * Yesterday calendar day in server time.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function window(): array
    {
        return [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()];
    }
}
