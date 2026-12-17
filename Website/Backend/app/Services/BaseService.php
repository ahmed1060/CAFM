<?php

namespace App\Services;

use App\Repositories\BaseRepository;
use App\Traits\ResponseApiTrait;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;

class BaseService
{
    use ResponseApiTrait;

    /**
     * Base service construct.
     *
     * @param  \App\Repositories\BaseRepository $baseRepository
     */
    public function __construct(private BaseRepository $baseRepository)
    {
    }

    /**
     * Return list of objects with required configurations.
     *
     * @param  Model       $model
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
        return $this->baseRepository->list(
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

    /**
     * Pluck column to array.
     *
     * @param  string   $column
     * @param  callable $callback
     *
     * @return void
     */
    public function serializeColumnToArray(string $column, callable $callback)
    {
        return $this->baseRepository->serializeColumnToArray($column, $callback);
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
        return $this->baseRepository->findByColumnName($column, $value);
    }

    /**
     * Find by column name.
     *
     * @param  string $column
     * @param  string $value
     *
     * @return model
     */
    public function findFirst(array $conditions = [], $callback = null, bool $findFirst = true, $restore = false)
    {
        return $this->baseRepository->findFirst($conditions, $callback, $findFirst, $restore);
    }

    /**
     * Find by column name.
     *
     * @param  string $column
     * @param  string $value
     *
     * @return model
     */
    public function updateByListOfConditions(array $conditions, array $data)
    {
        return $this->baseRepository->updateByListOfConditions($conditions, $data);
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
        return $this->baseRepository->sum($column, $conditions, $callback);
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
        return $this->baseRepository->count($callback, $withTrashed);
    }

    /**
     * Find by column name.
     *
     * @param  string $column
     * @param  string $value
     *
     * @return model
     */
    public function where($callback, $withTrashed = false, $findFirst = true)
    {
        return $this->baseRepository->where($callback, $withTrashed, $findFirst);
    }

    /**
     * Create new record.
     *
     * @param  array $data
     *
     * @return model
     */
    public function create($data)
    {
        return $this->baseRepository->create($data);
    }

    /**
     * Create or update model.
     *
     * @param  array $data
     *
     * @return model
     */
    public function updateOrCreate($conditions, $data)
    {
        return $this->baseRepository->updateOrCreate($conditions, $data);
    }

    /**
     * Delete object.
     *
     * @param       $model
     * @param false $force_delete
     */
    public function delete($model, bool $force_delete = false)
    {
        $this->baseRepository->delete($model, $force_delete);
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
        return $this->baseRepository->update($model, $data);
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
        $this->baseRepository->attachRelations($model, $relation, $ids);
    }

    /**
     * Load relations.
     *
     * @param       $model
     * @param array $relations
     */
    public function loadRelations($model, array $relations)
    {
        return $this->baseRepository->loadRelations($model, $relations);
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
        $this->baseRepository->syncRelations($model, $relation, $ids);
    }

    /**
     * Replace a relation's links with exactly these ids; an empty list clears them.
     */
    public function replaceRelations($model, $relation, array $ids)
    {
        $this->baseRepository->replaceRelations($model, $relation, $ids);
    }

    /**
     * Detach relations.
     *
     * @param       $model
     * @param       $relation
     */
    public function detachRelation($model, $relation)
    {
        $this->baseRepository->detachRelation($model, $relation);
    }

    /**
     * Delete relations.
     *
     * @param       $model
     * @param       $relation
     */
    public function deleteRelation($model, $relation)
    {
        $this->baseRepository->deleteRelation($model, $relation);
    }
}
