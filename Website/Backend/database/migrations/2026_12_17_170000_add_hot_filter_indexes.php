<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P1-39 (DB-03, PERF-07): indexes for the columns every list, card and report filters and sorts on.
 * Each composite index starts with the column the foreign key needs, so the foreign keys keep working.
 */
return new class () extends Migration {
    /** @var array<string, array<string, list<string>>> */
    private const INDEXES = [
        'work_orders' => [
            'wo_site_type_created_idx' => ['site_id', 'work_order_type', 'created_at'],
            'wo_site_type_completed_idx' => ['site_id', 'work_order_type', 'completed_at'],
            'wo_site_status_idx' => ['site_id', 'status'],
            'wo_assignee_status_idx' => ['assigned_to', 'status'],
        ],
        'notifications' => [
            'notif_user_feed_idx' => ['user_id', 'status', 'read_at', 'created_at'],
        ],
        'assets' => [
            'assets_site_status_idx' => ['site_id', 'status'],
        ],
        'system_logs' => [
            'system_logs_created_idx' => ['created_at'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $t) use ($indexes) {
                foreach ($indexes as $name => $columns) {
                    $t->index($columns, $name);
                }
            });
        }
    }

    /**
     * MySQL quietly drops the index it made for a foreign key once one of these composite
     * indexes can serve it. Before a composite index goes, the foreign key gets its own index
     * back, under the name MySQL gave it, so the rollback leaves the table as it was.
     */
    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach ($indexes as $name => $columns) {
                $leading = $columns[0];
                $foreignKey = $this->foreignKeyOn($table, $leading);

                if ($foreignKey !== null && ! $this->otherIndexStartsWith($table, $leading, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->index([$leading], $foreignKey));
                }

                Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
            }
        }
    }

    private function foreignKeyOn(string $table, string $column): ?string
    {
        $row = DB::selectOne(
            'SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL
             LIMIT 1',
            [$table, $column]
        );

        return $row?->name;
    }

    private function otherIndexStartsWith(string $table, string $column, string $except): bool
    {
        return DB::table('information_schema.STATISTICS')
            ->whereRaw('TABLE_SCHEMA = DATABASE()')
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', $column)
            ->where('SEQ_IN_INDEX', 1)
            ->where('INDEX_NAME', '!=', $except)
            ->exists();
    }
};
