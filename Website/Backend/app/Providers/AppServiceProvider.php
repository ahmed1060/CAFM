<?php

namespace App\Providers;

use App\Models\Company;
use App\Observers\CompanyObserver;
use App\Support\Audit\AuditSource;
use App\Support\WorkOrderExecution;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Event;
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
        // Step 5.3: it knows when a change of links is already being logged.
        $this->app->scoped(\App\Support\Audit\AuditTrail::class);
        $this->app->scoped(\App\Support\Audit\AuditReader::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Company::observe(CompanyObserver::class);
        \App\Models\WorkOrder::observe(\App\Observers\WorkOrderAssetObserver::class);

        // Step 5.3 (A6): what a job or a command changes carries the name of who asked, or its own.
        Context::dehydrating(AuditSource::dehydrating(...));
        Event::listen(JobProcessing::class, fn (JobProcessing $event) => AuditSource::running($event->job->resolveName()));
        Event::listen(CommandStarting::class, fn (CommandStarting $event) => AuditSource::running((string) $event->command));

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
