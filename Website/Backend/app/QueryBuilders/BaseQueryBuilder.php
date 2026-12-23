<?php

namespace App\QueryBuilders;

use App\Support\TranslatableSearch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\LazyCollection;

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
        bool $paginate = true,
    ): Collection|LengthAwarePaginator|LazyCollection|array {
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

        // P1-39 (PERF-01, BE-10, contract C6): a list is always paged. Without ?page the caller
        // gets the first page of up to MAX_PER_PAGE rows, so an old client that never asked
        // for a page still sees its usual short lists, and nobody can load a whole table.
        // Only server code that streams every row (exports) passes paginate: false.
        if (! $paginate) {
            // P1-39 (PERF-09): exports read rows 500 at a time instead of loading the whole
            // table; the id tiebreaker keeps page boundaries stable under a created_at sort.
            return $this->orderBy($this->getModel()->getQualifiedKeyName())->lazy(500);
        }

        return $this->paginate(self::listPerPage());
    }

    /**
     * Page size for a list: the client's per_page (1 to MAX_PER_PAGE), else the model's
     * default when the client pages, else MAX_PER_PAGE for a client that did not ask for a page.
     */
    public static function listPerPage(): ?int
    {
        return self::perPage() ?? (request()->filled('page') ? null : self::MAX_PER_PAGE);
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
