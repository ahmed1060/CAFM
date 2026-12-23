<?php

namespace App\Traits;

use App\Enums\SiteStatusEnum;
use App\Models\Site;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * P1-34 (INT-07, owner decision 17 Dec): an inactive site is read-only. People still sign in,
 * see its history and finish its open work, but nothing new is added there: no new record,
 * and no existing record moved into it. Every create path (screens, mobile, imports, jobs)
 * goes through the model, so the rule lives here.
 */
trait OnlyNewAtOpenSites
{
    public static function bootOnlyNewAtOpenSites(): void
    {
        static::creating(function (Model $model) {
            static::assertSiteTakesNewWork($model->getAttribute('site_id'));
        });

        static::updating(function (Model $model) {
            if ($model->isDirty('site_id')) {
                static::assertSiteTakesNewWork($model->getAttribute('site_id'));
            }
        });
    }

    public static function assertSiteTakesNewWork(mixed $siteId): void
    {
        if ($siteId === null || $siteId === '') {
            return;
        }

        $status = Site::withoutGlobalScopes()->whereKey((int) $siteId)->value('status');
        if ($status !== null && (int) $status === SiteStatusEnum::INACTIVE) {
            throw ValidationException::withMessages([
                'site_id' => 'This site is inactive, so nothing new can be added there.',
            ]);
        }
    }
}
