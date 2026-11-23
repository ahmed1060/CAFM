<?php

namespace App\Observers;

use App\Models\Company;
use App\Support\NotificationSettings;

class CompanyObserver
{
    public function creating(Company $company): void
    {
        if (is_array($company->notification_settings) && $company->notification_settings !== []) {
            return;
        }

        $company->notification_settings = NotificationSettings::defaults();
    }
}
