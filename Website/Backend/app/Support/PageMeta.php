<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** The page of a list, for a reply that isn't built by a resource collection (decision D22). */
final class PageMeta
{
    /** @return array{current_page:int, last_page:int, per_page:int, total:int} */
    public static function of(LengthAwarePaginator $page): array
    {
        return [
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
        ];
    }

    /** @return array{current_page:int, last_page:int, per_page:int, total:int} */
    public static function empty(int $perPage = 25): array
    {
        return ['current_page' => 1, 'last_page' => 1, 'per_page' => $perPage, 'total' => 0];
    }
}
