<?php

namespace App\QueryBuilders;

use App\Support\TranslatableSearch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class BaseQueryBuilder extends Builder
{
    /** SEC-19: the most rows one page may ask for (contract C6 with the clients). */
    public const MAX_PER_PAGE = 100;

    /**
     * The requested page size, kept between 1 and {@see self::MAX_PER_PAGE}.
     * Null keeps the model's default page size.
     */
    public static function perPage(): ?int
    {
        $requested = request('per_page');
        if ($requested === null || $requested === '') {
            return null;
        }

        return min(max((int) $requested, 1), self::MAX_PER_PAGE);
    }

    /**
     * General list function for models.
     *
     * @param  array                                                                                                $withRelations
     * @param  array                                                                                                $withCountRelations
     * @param  bool                                                                                              $paginate
     * @param  string                                                                                               $orderBy
     * @param  string                                                                                               $orderType
     * @param  callable|null                                                                                        $callback
     *
     * @return \Illuminate\Database\Eloquent\Collection|\Illuminate\Contracts\Pagination\LengthAwarePaginator|array
     */
    public function list(
        array    $withRelations = [],
        array    $withCountRelations = [],
        string   $orderBy = 'id',
        string   $orderType = 'desc',
        bool $enableDefaultSort = true,
        callable $callback = null,
        bool $withTrashed = false,
    ): Collection|LengthAwarePaginator|array {
        if ($enableDefaultSort) {
            $this->orderBy($orderBy, $orderType);
        }

        if (! empty($withCountRelations)) {
            $this->withCount($withCountRelations);
        }

        $this->mapRequestFilters();
        $this->mapRequestSearchKey();

        if (! empty($withRelations)) {
            $this->with($withRelations);
        }

        if ($callback) {
            $callback($this);
        }

        if ($withTrashed) {
            $this->withTrashed();
        }

        return request('page') ? $this->paginate(self::perPage()) : $this->get();
    }

    /**
     * Find column by name.
     *
     * @param  string                                   $column
     * @param  string                                   $value
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function findByColumnName(string $column, string $value): Model|null
    {
        return $this->where($column, $value)->first();
    }

    /**
     * Map request filters.
     * Uses direct query parameters (e.g., ?status=1) that match the model's filterable attributes.
     *
     * @return void
     */
    private function mapRequestFilters()
    {
        $filterableAttributes = $this->getModel()->filterable ?? [];

        foreach ($filterableAttributes as $attribute) {
            // Use direct query parameter (e.g., status=1)
            $value = request($attribute);
            
            if ($value !== null && $value !== '') {
                $this->where($attribute, $value);
            }
        }
    }

    /**
     * Map request search keys.
     * Searches across the model's searchable attributes.
     *
     * @return void
     */
    private function mapRequestSearchKey()
    {
        $searchKey = request('search_key');
        if (! $searchKey) {
            return;
        }

        $searchableAttributes = $this->getModel()->searchable ?? [];

        if ($searchableAttributes === []) {
            return;
        }

        $this->where(function (Builder $query) use ($searchableAttributes, $searchKey) {
            TranslatableSearch::apply($query, $searchableAttributes, (string) $searchKey);
        });
    }
}
