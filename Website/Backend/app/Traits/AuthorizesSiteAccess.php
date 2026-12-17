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

        // P1-33: a checklist is offered at one or more sites; any one of them is enough to see it.
        if ($model instanceof \App\Models\Checklist) {
            $this->authorizeChecklistAccess($model);

            return;
        }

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

    /**
     * P1-33 (owner decision 17 Dec): seeing or using a checklist needs one of its sites.
     * Changing it (or its tasks) needs every one of its sites, so a checklist shared across
     * companies is changed by the super admin only. A checklist with no site is the super admin's.
     */
    protected function authorizeChecklistAccess(\App\Models\Checklist $checklist, bool $toChange = false): void
    {
        $user = request()->user();

        if ($user->isSuperAdmin()) {
            return;
        }

        $siteIds = $checklist->siteIds();

        abort_if($siteIds === [], 403, 'You do not have access to this checklist.');

        $allowed = array_values(array_filter($siteIds, fn (int $siteId) => Gate::allows('access-site', $siteId)));

        if ($toChange) {
            abort_if(count($allowed) !== count($siteIds), 403, 'This checklist is shared with sites you can\'t manage, so only the super admin can change it.');

            return;
        }

        abort_if($allowed === [], 403, 'You do not have access to this checklist.');
    }
}
