<?php

namespace App\Providers;

use App\Models\Company;
use App\Observers\CompanyObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Company::observe(CompanyObserver::class);
        // V7 / CAFM Industrial (S2). V7-TEMP(P1-25): moves into the work-order state machine.
        \App\Models\WorkOrder::observe(\App\Observers\Industrial\WorkOrderAssetObserver::class);
        \App\Models\PpmPlan::observe(\App\Observers\Industrial\PpmPlanScheduleObserver::class); // V7 S4
    }
}
