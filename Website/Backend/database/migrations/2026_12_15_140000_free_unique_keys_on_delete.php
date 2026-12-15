<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P1-28 (DB-05). Owner decision D6: a deleted user's email or employee ID and a
 * deleted asset's serial number can be used again.
 *
 * The old unique indexes also covered soft-deleted rows. They are replaced by
 * unique indexes on generated columns that hold the value only while the row is
 * not deleted, so live rows stay unique and deleted rows keep their real value.
 *
 * Site codes and asset category codes get the unique index they never had.
 * Any duplicates already stored are renamed first (suffix with the row id).
 */
return new class () extends Migration {
    private const FREED = [
        // table => [column, old index, generated column]
        ['users', 'email', 'users_email_unique', 'active_email'],
        ['users', 'employee_id', 'users_employee_id_unique', 'active_employee_id'],
        ['assets', 'serial_number', 'assets_serial_number_unique', 'active_serial_number'],
    ];

    public function up(): void
    {
        foreach (self::FREED as [$table, $column, $oldIndex, $active]) {
            Schema::table($table, function (Blueprint $t) use ($column, $oldIndex, $active) {
                $t->dropUnique($oldIndex);
                $t->string($active)->nullable()
                    ->storedAs("IF(`deleted_at` IS NULL, `{$column}`, NULL)");
                $t->unique($active);
            });
        }

        $this->dedupe('sites', 'site_code');
        Schema::table('sites', fn (Blueprint $t) => $t->unique('site_code'));

        $this->dedupe('asset_categories', 'code');
        Schema::table('asset_categories', fn (Blueprint $t) => $t->unique('code'));
    }

    public function down(): void
    {
        Schema::table('asset_categories', fn (Blueprint $t) => $t->dropUnique(['code']));
        Schema::table('sites', fn (Blueprint $t) => $t->dropUnique(['site_code']));

        foreach (array_reverse(self::FREED) as [$table, $column, $oldIndex, $active]) {
            Schema::table($table, function (Blueprint $t) use ($column, $oldIndex, $active) {
                $t->dropUnique([$active]);
                $t->dropColumn($active);
                $t->unique($column, $oldIndex);
            });
        }
    }

    /** Give every repeat of a value (after the first row) a "-{id}" suffix. */
    private function dedupe(string $table, string $column): void
    {
        $repeated = DB::table($table)
            ->select($column)
            ->whereNotNull($column)
            ->groupBy($column)
            ->havingRaw('COUNT(*) > 1')
            ->pluck($column);

        foreach ($repeated as $value) {
            $ids = DB::table($table)->where($column, $value)->orderBy('id')->pluck('id')->slice(1);
            foreach ($ids as $id) {
                $suffix = '-'.$id;
                // Both code columns are 10 characters wide.
                DB::table($table)->where('id', $id)->update([$column => substr((string) $value, 0, 10 - strlen($suffix)).$suffix]);
            }
        }
    }
};
