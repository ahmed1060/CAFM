<?php

namespace App\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

abstract class BaseRepository
{
    /**
     * @return class-string<Model|BaseQueryBuilder>
     */
    abstract public function model(): string;
    /**
     * @var bool
     * Indicates whether caching is enabled. Defaults to false.
     */
    protected bool $useCache = false;

    /**
     * @var string
     * The prefix used to generate cache keys. Defaults to 'table'.
     */
    protected $cacheKeyPrefix = 'table';

    /**
     * @var int
     * The time-to-live (TTL) for cached items, in seconds. Defaults to 3600 (1 hour).
     */
    protected $ttl = 3600 * 24; // 1 day

    /**
     * Get the cache store in use.
     */
    protected function cacheStore()
    {
        return Cache::store(config('cache.default'));
    }

    /**
     * Determine if Redis cache is available.
     */
    protected function canUseRedis(): bool
    {
        return config('cache.default') === 'redis' && class_exists('Redis');
    }

    /**
     * Store a value in the Redis cache.
     *
     * This method stores a given value in the Redis cache under the specified key.
     * If a TTL is provided, the cache will expire after that period; otherwise, it will store indefinitely.
     *
     * @param string $key The cache key.
     * @param mixed $value The value to store.
     * @param int|null $ttl The time-to-live in seconds (optional).
     * @return mixed The stored value.
     */
    protected function putCacheValue($key, $value, $ttl = null)
    {
        if ($ttl) {
            // Store with TTL if provided
            $this->cacheStore()->put($key, $value, $ttl);
        } else {
            // Store indefinitely if no TTL is provided
            $this->cacheStore()->put($key, $value);
        }

        // Return the newly cached value
        return $value;
    }

    /**
     * Retrieve a value from the Redis cache.
     *
     * This method attempts to retrieve a value from the Redis cache based on the specified key.
     * If the key does not exist in the cache, it returns null.
     *
     * @param string $key The cache key.
     * @return mixed|null The cached value, or null if not found.
     */
    protected function getCachedValue($key)
    {
        // Check if the key exists and return its value, otherwise return null
        $store = $this->cacheStore();

        return $store->has($key) ? $store->get($key) : null;
    }

    /**
     * Generate a cache key based on the model's table name and any additional keys.
     *
     * This method generates a unique cache key by combining the model's table name, any additional keys passed as arguments,
     * and any query string parameters from the current request.
     *
     * @param mixed ...$keys Additional keys to append to the base cache key.
     * @return string The generated cache key.
     */
    protected function generateCacheKey(...$keys): string
    {
        // Generate the base cache key from the model's table name
        $baseKey = $this->cacheKeyPrefix . "_" . app($this->model())->getTable();

        // Append any additional keys provided as arguments
        if (! empty($keys)) {
            $baseKey .= "_" . md5(json_encode($keys));
        }

        // Append query string parameters to the key if available
        $queryParams = request()->getQueryString();
        if (! empty($queryParams)) {
            $baseKey .= "_" . md5($queryParams);
        }

        return $baseKey;
    }

    /**
     * Flush the cache for a specific table.
     *
     * This method removes all cache entries for the table associated with the current model.
     * It retrieves all Redis keys matching the table's prefix and deletes them.
     */
    protected function flushTableCache()
    {
        if (! $this->canUseRedis()) {
            return;
        }

        // Generate the base cache key using the model's table name
        $baseKey = $this->cacheKeyPrefix . "_" . app($this->model())->getTable();

        // Get all Redis keys that match the table's cache key prefix
        $keys = Redis::keys("{$baseKey}*");

        // Delete each key found
        if (! empty($keys)) {
            Redis::del($keys);
        }
    }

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
        bool $withTrashed = false
    ): Collection|LengthAwarePaginator|array {
        // Generate a unique cache key based on function parameters
        $cacheKey = $this->generateCacheKey(
            $withRelations,
            $withCountRelations,
            $orderBy,
            $orderType,
            $enableDefaultSort,
            $callback,
            $withTrashed
        );

        // Attempt to retrieve from cache if caching is enabled
        if ($this->useCache) {
            $cachedList = $this->getCachedValue($cacheKey);

            if ($cachedList !== null) {
                Log::info('##### return list from cache with cache key ' . $cacheKey . ' and count is :' . count($cachedList));

                return $cachedList;
            }
        }

        // Fetch results from the database using BaseQueryBuilder
        $result = $this->model()::list(
            $withRelations,
            $withCountRelations,
            $orderBy,
            $orderType,
            $enableDefaultSort,
            $callback,
            $withTrashed
        );

        // Store in cache if caching is enabled
        if ($this->useCache) {
            Log::info('##### put new list from db to cache for table: ' . $cacheKey);
            $this->putCacheValue($cacheKey, $result, $this->ttl);
        }

        return $result;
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
            return $query->where($conditions);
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
        $this->flushTableCache();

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
        $this->flushTableCache();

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
        $this->flushTableCache();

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
        $this->flushTableCache();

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
        $this->flushTableCache();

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
        $this->flushTableCache();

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
        $this->flushTableCache();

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
        $this->flushTableCache();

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
        $this->flushTableCache();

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
        $this->flushTableCache();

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
        $this->flushTableCache();

        return DB::statement($query, $bindings);
    }
}
