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
        // P1-39 (PERF-14): site -> company map for audit rows, one per request or job.
        $this->app->scoped(\App\Support\SiteCompanyLookup::class);
        $this->app->scoped(\App\Support\RequestUserLookup::class);
        $this->app->scoped(\App\Support\LatePpmLock::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Company::observe(CompanyObserver::class);
        // V7 / CAFM Industrial (S2, S4): Industrial machine status, PPM dates and running-hours count.
        \App\Models\WorkOrder::observe(\App\Observers\Industrial\WorkOrderAssetObserver::class);
        \App\Models\PpmPlan::observe(\App\Observers\Industrial\PpmPlanScheduleObserver::class); // V7 S4

        // FRM-07: one password rule for every place a password is set
        // (change, reset, user create and update). Clients mirror it.
        Password::defaults(fn () => Password::min(8));

        // P1-39 (PERF-02): outside production a relation read without eager loading is an
        // error, so an N+1 query shows up in tests and on the dev server, not in production.
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(! $this->app->isProduction());
        // Tests fail on it; the dev server only logs it, so an unseen path still answers.
        if (! $this->app->runningUnitTests()) {
            \Illuminate\Database\Eloquent\Model::handleLazyLoadingViolationUsing(
                fn ($model, string $relation) => \Illuminate\Support\Facades\Log::warning('lazy_loading', [
                    'model' => $model::class,
                    'relation' => $relation,
                ])
            );
        }
    }
}
