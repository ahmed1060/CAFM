<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class TranslatableSearch
{
    /**
     * Apply case-insensitive LIKE search on plain and JSON translatable columns
     * (MySQL JSON_EXTRACT for en/ar). JSON_UNQUOTE results are often binary-collated,
     * so comparisons use LOWER() on both sides.
     *
     * @param  Builder<\Illuminate\Database\Eloquent\Model>  $query
     * @param  array<int, string>  $columns  Simple column names or table.column
     */
    public static function apply(Builder $query, array $columns, string $searchKey, string $boolean = 'and'): void
    {
        $searchKey = trim($searchKey);
        if ($searchKey === '' || $columns === []) {
            return;
        }

        $like = self::likePattern($searchKey);
        $wrap = $boolean === 'or' ? 'orWhere' : 'where';

        $query->{$wrap}(function (Builder $group) use ($columns, $like) {
            foreach ($columns as $index => $column) {
                $columnSql = self::quoteColumn($column);
                if ($columnSql === null) {
                    continue;
                }

                $clause = $index === 0 ? 'where' : 'orWhere';
                $group->{$clause}(function (Builder $inner) use ($columnSql, $like) {
                    // Plain / JSON text cell — force CI via LOWER().
                    $inner->whereRaw("LOWER({$columnSql}) LIKE ?", [$like]);

                    if (self::supportsJsonExtract()) {
                        // JSON_EXTRACT values often use utf8mb4_bin (case-sensitive).
                        $inner->orWhereRaw(
                            "(JSON_VALID({$columnSql}) AND LOWER(JSON_UNQUOTE(JSON_EXTRACT({$columnSql}, '$.en'))) LIKE ?)",
                            [$like]
                        )->orWhereRaw(
                            "(JSON_VALID({$columnSql}) AND LOWER(JSON_UNQUOTE(JSON_EXTRACT({$columnSql}, '$.ar'))) LIKE ?)",
                            [$like]
                        );
                    }
                });
            }
        });
    }

    /**
     * Case-insensitive LIKE on a plain (non-JSON) column.
     *
     * @param  Builder<\Illuminate\Database\Eloquent\Model>  $query
     */
    public static function whereLike(Builder $query, string $column, string $searchKey, string $boolean = 'and'): void
    {
        $columnSql = self::quoteColumn($column);
        if ($columnSql === null) {
            return;
        }

        $like = self::likePattern($searchKey);
        if ($boolean === 'or') {
            $query->orWhereRaw("LOWER({$columnSql}) LIKE ?", [$like]);

            return;
        }

        $query->whereRaw("LOWER({$columnSql}) LIKE ?", [$like]);
    }

    public static function likePattern(string $searchKey): string
    {
        return '%' . mb_strtolower(self::escapeLike(trim($searchKey)), 'UTF-8') . '%';
    }

    private static function supportsJsonExtract(): bool
    {
        return DB::connection()->getDriverName() === 'mysql';
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }

    /**
     * Allow only safe identifiers: column or table.column
     */
    private static function quoteColumn(string $column): ?string
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $column)) {
            return null;
        }

        $parts = explode('.', $column);

        return implode('.', array_map(
            static fn (string $part) => '`' . str_replace('`', '``', $part) . '`',
            $parts
        ));
    }
}
