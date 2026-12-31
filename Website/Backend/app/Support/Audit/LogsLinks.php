<?php

namespace App\Support\Audit;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Logs what a change of links added and took away. The outermost call writes the one line. */
trait LogsLinks
{
    public function attach($ids, array $attributes = [], $touch = true)
    {
        return $this->logged(fn () => parent::attach($ids, $attributes, $touch));
    }

    public function detach($ids = null, $touch = true)
    {
        return $this->logged(fn () => parent::detach($ids, $touch));
    }

    public function sync($ids, $detaching = true)
    {
        return $this->logged(fn () => parent::sync($ids, $detaching));
    }

    private function logged(\Closure $change): mixed
    {
        return app(AuditTrail::class)->links(
            $this->getParent(),
            (string) $this->getRelationName(),
            fn () => $this->linked(),
            $change,
        );
    }

    /** @return list<int|string> ids, or the names of roles and permissions: their ids mean nothing to a reader */
    private function linked(): array
    {
        $ids = $this->newPivotQuery()->pluck($this->getRelatedPivotKeyName())->map(fn ($id) => (int) $id)->all();
        $related = $this->getRelated();

        return $related instanceof Role || $related instanceof Permission
            ? $related->newQuery()->whereKey($ids)->orderBy('name')->pluck('name')->all()
            : $ids;
    }
}
