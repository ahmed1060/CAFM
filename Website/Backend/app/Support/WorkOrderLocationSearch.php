<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Professional location search for work orders.
 *
 * Supports free-text (WO number, description) and location path keys such as:
 *   25-Building 312-Gardenia
 *   25 / Building 312 / Gardenia
 *   25 > Building 312 > Gardenia
 *
 * Path shape: unit-building-site / unit-building-project (middle segment may contain hyphens).
 * All matching is case-insensitive.
 */
class WorkOrderLocationSearch
{
    public const MIN_TERM_LENGTH = 2;

    /**
     * Apply search_key constraints to a work-order query (OR across match strategies).
     */
    public static function apply(Builder $query, ?string $searchKey): void
    {
        $searchKey = self::normalize($searchKey);
        // P1-39 (PERF-08): one character matches almost every row and costs a full scan with
        // six subqueries per row, so a search needs at least MIN_TERM_LENGTH characters.
        if (mb_strlen($searchKey) < self::MIN_TERM_LENGTH) {
            return;
        }

        $query->where(function (Builder $q) use ($searchKey) {
            TranslatableSearch::whereLike($q, 'wo_number', $searchKey);
            TranslatableSearch::whereLike($q, 'description', $searchKey, 'or');
            TranslatableSearch::whereLike($q, 'sub_location', $searchKey, 'or');
            TranslatableSearch::whereLike($q, 'location', $searchKey, 'or');

            // Single-token / partial: match any location piece.
            $q->orWhereHas('unit', fn (Builder $unitQuery) => self::matchUnit($unitQuery, $searchKey));
            $q->orWhereHas('building', fn (Builder $buildingQuery) => self::matchTranslatableName($buildingQuery, $searchKey));
            $q->orWhereHas('site', fn (Builder $siteQuery) => self::matchTranslatableName($siteQuery, $searchKey));

            // Structured path: unit-building-site (all provided segments must match).
            $path = self::parseLocationPath($searchKey);
            if ($path !== null) {
                $q->orWhere(function (Builder $pathQuery) use ($path) {
                    if ($path['unit'] !== null) {
                        $pathQuery->whereHas('unit', fn (Builder $unitQuery) => self::matchUnit($unitQuery, $path['unit']));
                    }
                    if ($path['building'] !== null) {
                        $pathQuery->whereHas(
                            'building',
                            fn (Builder $buildingQuery) => self::matchTranslatableName($buildingQuery, $path['building'])
                        );
                    }
                    if ($path['site'] !== null) {
                        $pathQuery->whereHas(
                            'site',
                            fn (Builder $siteQuery) => self::matchTranslatableName($siteQuery, $path['site'])
                        );
                    }
                });
            }
        });
    }

    /**
     * @return array{unit:?string,building:?string,site:?string}|null
     */
    public static function parseLocationPath(string $searchKey): ?array
    {
        $normalized = self::normalizePathSeparators($searchKey);
        $parts = array_values(array_filter(
            array_map(static fn (string $part) => trim($part), explode('-', $normalized)),
            static fn (string $part) => $part !== ''
        ));

        $count = count($parts);
        if ($count < 2) {
            return null;
        }

        if ($count === 2) {
            return [
                'unit' => $parts[0],
                'building' => $parts[1],
                'site' => null,
            ];
        }

        return [
            'unit' => $parts[0],
            'building' => implode('-', array_slice($parts, 1, -1)),
            'site' => $parts[$count - 1],
        ];
    }

    public static function normalize(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }

    private static function normalizePathSeparators(string $value): string
    {
        $value = preg_replace('/\s*[\/|>]\s*/u', '-', $value) ?? $value;
        $value = preg_replace('/\s*-\s*/u', '-', $value) ?? $value;

        return trim($value, "- \t\n\r\0\x0B");
    }

    private static function matchUnit(Builder $query, string $term): void
    {
        $query->where(function (Builder $q) use ($term) {
            TranslatableSearch::whereLike($q, 'unit_code', $term);
            TranslatableSearch::apply($q, ['name'], $term, 'or');
        });
    }

    private static function matchTranslatableName(Builder $query, string $term): void
    {
        TranslatableSearch::apply($query, ['name'], $term);
    }
}
