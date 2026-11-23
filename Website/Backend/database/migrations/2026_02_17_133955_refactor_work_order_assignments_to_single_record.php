<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Step 1: Migrate existing assignment records to status history
        // Migrate all assignment records that have a status to status history
        DB::statement("
            INSERT INTO work_order_status_history (work_order_id, status, changed_by, comments, created_at)
            SELECT 
                work_order_id,
                status,
                assigned_by as changed_by,
                COALESCE(on_hold_comments, remarks) as comments,
                created_at
            FROM work_order_assignments
            WHERE status IS NOT NULL
            ORDER BY created_at ASC
        ");

        // Step 2: Delete duplicate assignment records, keeping only the latest one per work_order_id
        // This consolidates multiple assignment records into a single record per work order
        DB::statement("
            DELETE wo1 FROM work_order_assignments wo1
            INNER JOIN work_order_assignments wo2
            WHERE wo1.work_order_id = wo2.work_order_id
            AND wo1.id < wo2.id
        ");

        // Step 3: Add unique constraint on work_order_id
        DB::statement('ALTER TABLE work_order_assignments ADD UNIQUE KEY unique_work_order_assignment (work_order_id)');

        // Step 4: Remove status column (status now only in history)
        DB::statement('ALTER TABLE work_order_assignments DROP COLUMN status');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Add status column back
        DB::statement('ALTER TABLE work_order_assignments ADD COLUMN status TINYINT UNSIGNED NULL AFTER assigned_by');

        // MySQL rollback safety:
        // The FK on `work_order_assignments.work_order_id` requires an index on that column.
        // During `up()` we added a unique index (`unique_work_order_assignment`) and MySQL may
        // bind the FK to it; dropping it will fail unless there is another index on `work_order_id`.
        $uniqueIndexExists = (int) (DB::selectOne(
            "SELECT COUNT(*) AS cnt
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'work_order_assignments'
               AND INDEX_NAME = 'unique_work_order_assignment'"
        )->cnt ?? 0);

        $otherIndexExists = (int) (DB::selectOne(
            "SELECT COUNT(*) AS cnt
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'work_order_assignments'
               AND COLUMN_NAME = 'work_order_id'
               AND INDEX_NAME <> 'unique_work_order_assignment'"
        )->cnt ?? 0);

        $foreignKeys = DB::select(
            "SELECT
                rc.CONSTRAINT_NAME AS constraint_name,
                kcu.REFERENCED_TABLE_NAME AS referenced_table_name,
                kcu.REFERENCED_COLUMN_NAME AS referenced_column_name,
                rc.DELETE_RULE AS delete_rule,
                rc.UPDATE_RULE AS update_rule
            FROM information_schema.REFERENTIAL_CONSTRAINTS rc
            INNER JOIN information_schema.KEY_COLUMN_USAGE kcu
                ON rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
               AND rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
            WHERE kcu.TABLE_SCHEMA = DATABASE()
              AND kcu.TABLE_NAME = 'work_order_assignments'
              AND kcu.COLUMN_NAME = 'work_order_id'"
        );

        if ($uniqueIndexExists > 0 && $otherIndexExists === 0) {
            // Add a non-unique index to satisfy the FK (required before re-adding FK constraints).
            DB::statement('ALTER TABLE work_order_assignments ADD INDEX work_order_assignments_work_order_id_idx (work_order_id)');
        }

        if ($uniqueIndexExists > 0) {
            // Drop foreign keys first (so we can drop the index without MySQL error 1553),
            // then drop the unique index, and finally re-create the foreign keys.
            foreach ($foreignKeys as $fk) {
                DB::statement('ALTER TABLE work_order_assignments DROP FOREIGN KEY `' . $fk->constraint_name . '`');
            }

            DB::statement('ALTER TABLE work_order_assignments DROP INDEX unique_work_order_assignment');

            foreach ($foreignKeys as $fk) {
                DB::statement(
                    'ALTER TABLE work_order_assignments ADD CONSTRAINT `' . $fk->constraint_name . '` ' .
                    'FOREIGN KEY (work_order_id) REFERENCES `' . $fk->referenced_table_name . '`(`' . $fk->referenced_column_name . '`) ' .
                    'ON DELETE ' . $fk->delete_rule . ' ON UPDATE ' . $fk->update_rule
                );
            }
        }

        // Note: Cannot fully reverse the data migration as we've consolidated records
        // The status history table will remain with migrated data
    }
};
