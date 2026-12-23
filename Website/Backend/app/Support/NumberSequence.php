<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * P1-26 (PERF-04): hands out the next number of a series from a counter row
 * held under lockForUpdate(), in place of reading MAX()+1 with no lock.
 *
 * $floor returns the highest number already used in the series. It is read
 * when the counter row is first made, so existing numbers carry on, and again
 * when $catchUp is true (after a clash with a number that was set by hand or
 * imported), so the counter jumps past it.
 */
final class NumberSequence
{
    public static function next(string $key, callable $floor, bool $catchUp = false): int
    {
        return DB::transaction(function () use ($key, $floor, $catchUp): int {
            $row = self::lockedRow($key);

            if ($row === null) {
                DB::table('number_sequences')->insertOrIgnore([
                    'key' => $key,
                    'last_value' => max(0, (int) $floor()),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $row = self::lockedRow($key);
            }

            $last = (int) $row->last_value;

            if ($catchUp) {
                $last = max($last, (int) $floor());
            }

            $next = $last + 1;

            DB::table('number_sequences')
                ->where('key', $key)
                ->update(['last_value' => $next, 'updated_at' => now()]);

            return $next;
        }, 3);
    }

    private static function lockedRow(string $key): ?object
    {
        return DB::table('number_sequences')->where('key', $key)->lockForUpdate()->first();
    }
}
