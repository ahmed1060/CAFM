<?php

namespace App\Models\Concerns;

use App\Enums\SystemLogAction;
use App\Support\Audit\AuditedBelongsToMany;
use App\Support\Audit\AuditedMorphToMany;
use App\Support\Audit\AuditTrail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every change of this record leaves a line in the audit log (step 5.3): who, when, and the values
 * before and after. The line is saved with the change, so neither can exist without the other.
 *
 * A new model gets its log by using this trait. AuditCoverageTest fails for a model that has neither
 * the trait nor a written reason.
 */
trait Audited
{
    public static function bootAudited(): void
    {
        foreach (static::auditedEvents() as $event) {
            static::registerModelEvent($event, fn (self $model) => app(AuditTrail::class)->recordChanged($event, $model));
        }
    }

    /**
     * A model whose archive or delete already writes a line of its own leaves those events out.
     *
     * @return list<string> of created, updated, deleted, restored
     */
    protected static function auditedEvents(): array
    {
        return [SystemLogAction::RECORD_CREATED, SystemLogAction::RECORD_UPDATED, SystemLogAction::RECORD_DELETED, ...(method_exists(static::class, 'restored') ? [SystemLogAction::RECORD_RESTORED] : [])];
    }

    public function save(array $options = [])
    {
        return app(AuditTrail::class)->together($this->getConnection(), fn () => parent::save($options));
    }

    public function delete()
    {
        return app(AuditTrail::class)->together($this->getConnection(), fn () => parent::delete());
    }

    // The links of this record (a user's sites, a plan's assets) are logged like its own values.

    protected function newBelongsToMany(Builder $query, Model $parent, $table, $foreignPivotKey, $relatedPivotKey, $parentKey, $relatedKey, $relationName = null)
    {
        return new AuditedBelongsToMany($query, $parent, $table, $foreignPivotKey, $relatedPivotKey, $parentKey, $relatedKey, $relationName);
    }

    protected function newMorphToMany(Builder $query, Model $parent, $name, $table, $foreignPivotKey, $relatedPivotKey, $parentKey, $relatedKey, $relationName = null, $inverse = false)
    {
        return new AuditedMorphToMany($query, $parent, $name, $table, $foreignPivotKey, $relatedPivotKey, $parentKey, $relatedKey, $relationName, $inverse);
    }
}
