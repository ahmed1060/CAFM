<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * P1-28 (DB-11): every migration runs on an empty database, every down() undoes its
 * migration, and running them all again gives the same schema.
 *
 * Runs in the test database itself (CI's database user can't create another one) and
 * leaves it fully migrated for the tests that follow.
 */
class MigrationRollbackTest extends TestCase
{
    public function test_migrations_run_from_empty_roll_back_fully_and_run_again(): void
    {
        $this->artisan('migrate:fresh', ['--force' => true])->assertSuccessful();
        $firstSchema = $this->schemaSnapshot();
        $this->assertNotEmpty($firstSchema);

        $this->artisan('migrate:reset', ['--force' => true])->assertSuccessful();
        $this->assertSame(['migrations'], $this->tableNames(), 'Rolling back every migration should leave only the migrations table.');
        $this->assertSame(0, DB::table('migrations')->count());

        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->assertSame($firstSchema, $this->schemaSnapshot(), 'Migrating again after a full rollback should give the same schema.');

        // Later tests that use RefreshDatabase find the schema ready.
        RefreshDatabaseState::$migrated = true;
    }

    /** @return list<string> */
    private function tableNames(): array
    {
        $names = array_map(fn ($table) => $table['name'], Schema::getTables(DB::getDatabaseName()));
        sort($names);

        return array_values($names);
    }

    /** @return array<string, list<string>> */
    private function schemaSnapshot(): array
    {
        $database = DB::getDatabaseName();
        $columns = DB::select(
            'SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, GENERATION_EXPRESSION
             FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME, COLUMN_NAME',
            [$database]
        );
        $indexes = DB::select(
            'SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS cols
             FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ?
             GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE ORDER BY TABLE_NAME, INDEX_NAME',
            [$database]
        );
        $foreignKeys = DB::select(
            'SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.DELETE_RULE
             FROM information_schema.KEY_COLUMN_USAGE k
             JOIN information_schema.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
             WHERE k.TABLE_SCHEMA = ? ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME',
            [$database]
        );

        $snapshot = [];
        foreach ($columns as $c) {
            $snapshot[$c->TABLE_NAME][] = "col {$c->COLUMN_NAME} {$c->COLUMN_TYPE} null={$c->IS_NULLABLE} default=".var_export($c->COLUMN_DEFAULT, true)." gen={$c->GENERATION_EXPRESSION}";
        }
        foreach ($indexes as $i) {
            $snapshot[$i->TABLE_NAME][] = "index {$i->INDEX_NAME} unique=".($i->NON_UNIQUE ? 'no' : 'yes')." ({$i->cols})";
        }
        foreach ($foreignKeys as $f) {
            $snapshot[$f->TABLE_NAME][] = "fk {$f->CONSTRAINT_NAME} {$f->COLUMN_NAME} -> {$f->REFERENCED_TABLE_NAME}.{$f->REFERENCED_COLUMN_NAME} on delete {$f->DELETE_RULE}";
        }
        ksort($snapshot);

        return $snapshot;
    }
}
