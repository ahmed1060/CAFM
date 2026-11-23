<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Site;
use App\Support\NotificationSettings;

class NotificationSettingsService
{
    /**
     * @param  array<string, mixed>|null  $input
     * @return array{email: bool, push: bool, sla_breach_alerts: bool, daily_summary: bool, weekly_report: bool}
     */
    public function normalize(?array $input): array
    {
        $defaults = NotificationSettings::defaults();
        $input = $input ?? [];

        $out = $defaults;
        foreach (array_keys($defaults) as $key) {
            if (array_key_exists($key, $input)) {
                $out[$key] = (bool) $input[$key];
            }
        }

        return $out;
    }

    public function applyCompanyToSites(Company $company): void
    {
        $settings = $this->normalize($company->notification_settings);

        Site::query()
            ->where('company_id', $company->id)
            ->update(['notification_settings' => $settings]);
    }

    public function applyCompanyToSite(Company $company, Site $site): void
    {
        $settings = $this->normalize($company->notification_settings);
        $site->update(['notification_settings' => $settings]);
    }

    /**
     * Effective settings for a site (with company fallback).
     *
     * @return array{email: bool, push: bool, sla_breach_alerts: bool, daily_summary: bool, weekly_report: bool}
     */
    public function resolveForSite(?Site $site, ?Company $company): array
    {
        if ($site && is_array($site->notification_settings) && $site->notification_settings !== []) {
            return $this->normalize($site->notification_settings);
        }

        if ($company && is_array($company->notification_settings) && $company->notification_settings !== []) {
            return $this->normalize($company->notification_settings);
        }

        return NotificationSettings::defaults();
    }
}
