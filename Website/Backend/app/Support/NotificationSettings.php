<?php

namespace App\Support;

final class NotificationSettings
{
    public const KIND_SLA_BREACH = 'sla_breach';
    public const KIND_DAILY_SUMMARY = 'daily_summary';
    public const KIND_WEEKLY_REPORT = 'weekly_report';

    /**
     * Default settings (force-synced from company to sites).
     *
     * @return array{email: bool, push: bool, sla_breach_alerts: bool, daily_summary: bool, weekly_report: bool}
     */
    public static function defaults(): array
    {
        return [
            'email' => true,
            'push' => true,
            'sla_breach_alerts' => true,
            'daily_summary' => true,
            'weekly_report' => true,
        ];
    }
}
