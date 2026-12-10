<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    protected function authorization(): void
    {
        $this->gate();

        // Apply the same access rule in every environment.
        Horizon::auth(fn (): bool => Gate::allows('viewHorizon'));
    }

    protected function gate(): void
    {
        Gate::define('viewHorizon', fn (User $user): bool => $user->isSuperAdmin());
    }
}
