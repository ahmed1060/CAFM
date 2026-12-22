<?php

namespace App\Jobs;

use App\Jobs\Concerns\SendsSiteSummaries;
use App\Support\NotificationSettings;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendDailySummaryNotifications implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SendsSiteSummaries;
    use SerializesModels;

    /** P1-37 (BE-13): retried a few times; sites already sent are skipped (SendsSiteSummaries). */
    public int $tries = 3;

    public int $timeout = 600;

    /** Held for an hour, so a second run cannot start while one is queued or running. */
    public int $uniqueFor = 3600;

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300];
    }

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
