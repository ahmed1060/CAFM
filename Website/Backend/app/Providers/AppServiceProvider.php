<?php

namespace App\Providers;

use App\Models\Company;
use App\Observers\CompanyObserver;
use App\Support\WorkOrderExecution;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // P1-18: one on-behalf note per request.
        $this->app->scoped(WorkOrderExecution::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Company::observe(CompanyObserver::class);

        // FRM-07: one password rule for every place a password is set
        // (change, reset, user create and update). Clients mirror it.
        Password::defaults(fn () => Password::min(8));
    }
}
