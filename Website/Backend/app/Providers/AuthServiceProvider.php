<?php

namespace App\Providers;

use App\Models\User;
use App\Models\WorkOrder;
use App\Policies\WorkOrderPolicy;
use App\Services\ApiTokenRevocation;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        WorkOrder::class => WorkOrderPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // P1-14: a token stops working once its user is suspended or deactivated.
        Sanctum::authenticateAccessTokensUsing([ApiTokenRevocation::class, 'tokenIsAllowed']);

        Gate::define('access-site', fn (User $user, $siteId) => $user->hasAccessToSite((int) $siteId));
        Gate::define('is-admin', fn (User $user) => $user->isSuperAdminOrCompanyAdmin());

        Gate::before(function ($user, string $ability) {
            if ($user instanceof User && $user->isSuperAdmin()) {
                return true;
            }

            return null;
        });
    }
}
