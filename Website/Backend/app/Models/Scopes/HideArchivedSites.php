<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * P1-27: an archived site disappears for everyone.
 *
 * Only the super admin's archive endpoints read archived sites, by removing
 * this scope on purpose. History rows (work orders, incidents, work permits,
 * PPM plans, system logs) still load their archived site through their own
 * site() relation.
 */
class HideArchivedSites implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->whereNull($model->qualifyColumn('archived_at'));
    }
}
