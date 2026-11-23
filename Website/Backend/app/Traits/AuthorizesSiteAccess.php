<?php

namespace App\Traits;

use Illuminate\Support\Facades\Gate;

trait AuthorizesSiteAccess
{
    /**
     * Authorize access to a model based on the model's site_id (or resolved site).
     * Uses Gate 'access-site' which checks membership (and current_site_id) for non–super-admins.
     *
     * @param \Illuminate\Database\Eloquent\Model $model Model with site_id (e.g. WorkOrder) or that has a resolvable site (e.g. Floor via building->site_id)
     */
    protected function authorizeSiteAccessFor($model): void
    {
        $user = request()->user();

        if ($user->isSuperAdmin()) {
            return;
        }

        if ($model instanceof \App\Models\Site) {
            $modelSiteId = (int) $model->id;
        } else {
            $modelSiteId = $model->site_id ?? ($model->relationLoaded('building') ? $model->building?->site_id : null)
                ?? $model->building?->site_id ?? null;
            if ($modelSiteId === null) {
                $model->loadMissing('building');
                $modelSiteId = $model->building?->site_id;
            }
        }

        if ($modelSiteId === null) {
            abort(403, 'You do not have access to this resource.');
        }

        Gate::authorize('access-site', (int) $modelSiteId);
    }
}
