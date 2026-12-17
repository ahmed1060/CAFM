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

        abort_if($model === null, 403, 'You do not have access to this resource.');

        if ($model instanceof \App\Models\Site) {
            $modelSiteId = (int) $model->id;
        } else {
            $modelSiteId = $model->site_id;
            if ($modelSiteId === null && method_exists($model, 'building')) {
                $modelSiteId = $model->building?->site_id;
            }
        }

        if ($modelSiteId === null) {
            abort(403, 'You do not have access to this resource.');
        }

        Gate::authorize('access-site', (int) $modelSiteId);

        // P1-32 (CLS-04): a work order or PPM plan also needs its department to be visible to the user.
        if ($model instanceof \App\Models\WorkOrder
            && ! \App\Support\WorkOrderVisibility::canSeeDepartment($user, $model)) {
            abort(403, 'You do not have access to this work order.');
        }

        if ($model instanceof \App\Models\PpmPlan
            && ! \App\Support\WorkOrderVisibility::canSeeDepartment($user, $model)) {
            abort(403, 'You do not have access to this PPM plan.');
        }
    }
}
