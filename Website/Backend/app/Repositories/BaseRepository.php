<?php

namespace App\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

abstract class BaseRepository
{
    /**
     * @return class-string<Model|BaseQueryBuilder>
     */
    abstract public function model(): string;
    /*
     * P1-39 (PERF-13, BE-10): the old list cache is gone. It was never switched on, its keys
     * would have shared one user's scoped list with another, and every write ran a blocking
     * Redis KEYS scan that matched nothing.
     */

    /**
     * Return list of objects with required configurations.
     *
     * @param  Model      $model
     * @param  array         $withRelations
     * @param  array         $withCountRelations
     * @param  bool       $paginate
     * @param  string        $orderBy
     * @param  string        $orderType
     * @param  callable|null $callback
     */
    public function list(
        array    $withRelations = [],
        array    $withCountRelations = [],
        string   $orderBy = 'id',
        string   $orderType = 'desc',
        bool $enableDefaultSort = true,
        callable $callback = null,
        bool $withTrashed = false,
        bool $paginate = true,
    ): Collection|LengthAwarePaginator|LazyCollection|array {
        return $this->model()::list(
            $withRelations,
            $withCountRelations,
            $orderBy,
            $orderType,
            $enableDefaultSort,
            $callback,
            $withTrashed,
            $paginate,
        );
    }

    public function serializeColumnToArray(string $column, callable $callback)
    {
        return $this->model()::where($callback)->pluck($column)->toArray();
    }

    /**
     * Find by column name.
     *
     * @param  string $column
     * @param  string $value
     *
     * @return model
     */
    public function findByColumnName(string $column, $value)
    {
        return $this->model()::where($column, $value)->first();
    }

    /**
     * Find by column name.
     *
     * @param  string $column
     * @param  string $value
     *
     * @return model
     */
    public function sum($column, array $conditions = [], callable $callback = null)
    {
        $query = $this->model()::query();

        if ($callback) {
            $query->where($callback);
        }

        if (count($conditions)) {
            $query->where($conditions);
        }

        return $query->sum($column);
    }

    /**
     * Count numbers of records.
     *
     * @param  callable|null $callback
     *
     * @return int
     */
    public function count(callable $callback = null, bool $withTrashed = false)
    {
        $query = $this->model()::query();

        if ($withTrashed) {
            $query->withTrashed();
        }
        if ($callback) {
            $query->where($callback);
        }

        return $query->count();
    }

    /**
     * Find by column name.
     *
     * @param  string $column
     * @param  string $value
     *
     * @return model
     */
    public function findFirst(array $conditions = [], callable $callback = null, bool $findFirst = true, $restore = false)
    {
        $query = $this->model()::query();

        if (count($conditions) > 0) {

            $query->where($conditions);
        }

        if ($callback) {
            $query->where($callback);
        }

        if ($restore) {
            $query->restore();
        }

        if ($findFirst) {
            $query = $query->first();
        } else {
            $query = $query->get();
        }

        return $query;
    }

    /**
     * Update by list of conditions.
     *
     * @return model
     */
    public function updateByListOfConditions(array $conditions, array $newData)
    {

        return $this->model()::where($conditions)->update($newData);
    }

    /**
     * Find by callback.
     *
     * @param  [type] $callback
     * @param  [type] $findFirst
     *
     * @return void
     */
    public function where($callback, $withTrashed = false, $findFirst = true)
    {
        $query = $this->model()::where($callback);

        if ($withTrashed) {
            $query->withTrashed();
        }

        if ($findFirst) {
            $query = $query->first();
        } else {
            $query = $query->get();
        }

        return $query;
    }

    /**
     * Create data.
     *
     * @param  array $data
     *
     * @return model
     */
    public function create($data)
    {

        return $this->model()::create($data);
    }

    /**
     * Update object.
     *
     * @param array $data
     *
     * @return mixed
     */
    public function update($model, array $data)
    {

        $model->update($data);

        return $model->fresh();
    }

    /**
     * Delete object.
     *
     * @param       $model
     * @param false $force_delete
     */
    public function delete($model, bool $force_delete = false)
    {

        if ($force_delete) {
            $model->forceDelete();
        } else {
            $model->delete();
        }
    }

    /**
     * Attach relations.
     *
     * @param       $model
     * @param       $relation
     * @param array $ids
     */
    public function attachRelations($model, $relation, array $ids)
    {

        if (is_array($ids) && count($ids) > 0) {
            $model->$relation()->attach($ids);
        }
    }

    /**
     * Sync relations.
     *
     * @param       $model
     * @param       $relation
     * @param array $ids
     */
    public function syncRelations($model, $relation, array $ids)
    {

        if (is_array($ids) && count($ids) > 0) {
            $model->$relation()->sync($ids);
        }
    }

    /**
     * Replace a relation's links with exactly these ids, clearing them all when the list is empty.
     * P1-28 (DB-09): syncRelations() skips an empty list, so a cleared list kept the old links.
     */
    public function replaceRelations($model, $relation, array $ids)
    {

        $model->$relation()->sync($ids);
    }

    /**
     * Detach relations.
     *
     * @param       $model
     * @param       $relation
     */
    public function detachRelation($model, $relation)
    {

        $model->$relation()->detach();
    }

    /**
     * Delete relations.
     *
     * @param       $model
     * @param       $relation
     */
    public function deleteRelation($model, $relation)
    {

        $model->$relation()->delete();
    }

    /**
     * Load relations.
     *
     * @param       $model
     * @param array $relations
     */
    public function loadRelations($model, array $relations)
    {
        $model->load($relations);

        return $model;
    }

    /**
     * Load relations.
     *
     * @param       $model
     * @param array $relations
     */
    public function loadRelationsCount($model, array $relations)
    {
        $model->loadCount($relations);

        return $model;
    }

    /**
     * Create data.
     *
     * @param  array $data
     *
     * @return model
     */
    public function updateOrCreate(array $conditions, array $data)
    {

        return $this->model()::updateOrCreate($conditions, $data);
    }

    /**
     * Perform db statement.
     *
     * @param  array $data
     *
     * @return model
     */
    public function performDatabaseStatement($query, $bindings)
    {

        return DB::statement($query, $bindings);
    }
}
