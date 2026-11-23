<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     *
     * Add proper indexing to work_order_maintenance_tasks table for better query performance.
     */
    public function up(): void
    {
        Schema::table('work_order_maintenance_tasks', function (Blueprint $table) {
            // Index on work_order_id for faster lookups when fetching tasks for a work order
            $table->index('work_order_id', 'idx_womt_work_order_id');

            // Index on maintenance_task_id for faster lookups when fetching work orders for a task
            $table->index('maintenance_task_id', 'idx_womt_maintenance_task_id');

            // Index on completed status for filtering completed/incomplete tasks
            $table->index('completed', 'idx_womt_completed');

            // Index on completed_by for faster lookups when filtering by user
            $table->index('completed_by', 'idx_womt_completed_by');

            // Composite index for common query pattern: work_order_id + completed
            // Useful for queries like "get all incomplete tasks for a work order"
            $table->index(['work_order_id', 'completed'], 'idx_womt_wo_completed');

            // Index on completed_at for date-based queries and sorting
            $table->index('completed_at', 'idx_womt_completed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // MySQL rollback safety:
        // InnoDB requires that FK columns always have an index. When we try to drop the
        // index we added (`idx_womt_maintenance_task_id`), MySQL may still consider it
        // as the supporting index for the foreign key on `maintenance_task_id`.
        // Before dropping it, ensure there is at least one other index on that column.
        $idxWorkOrderIdCount = (int) (DB::selectOne(
            "SELECT COUNT(*) AS cnt
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'work_order_maintenance_tasks'
               AND INDEX_NAME = 'idx_womt_work_order_id'"
        )->cnt ?? 0);
        $workOrderOtherIndexCount = (int) (DB::selectOne(
            "SELECT COUNT(*) AS cnt
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'work_order_maintenance_tasks'
               AND COLUMN_NAME = 'work_order_id'
               AND INDEX_NAME <> 'idx_womt_work_order_id'"
        )->cnt ?? 0);

        if ($idxWorkOrderIdCount > 0 && $workOrderOtherIndexCount === 0) {
            DB::statement('ALTER TABLE work_order_maintenance_tasks ADD INDEX idx_womt_work_order_id_fk (work_order_id)');
        }

        $idxMaintenanceTaskIdCount = (int) (DB::selectOne(
            "SELECT COUNT(*) AS cnt
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'work_order_maintenance_tasks'
               AND INDEX_NAME = 'idx_womt_maintenance_task_id'"
        )->cnt ?? 0);
        $maintenanceTaskOtherIndexCount = (int) (DB::selectOne(
            "SELECT COUNT(*) AS cnt
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'work_order_maintenance_tasks'
               AND COLUMN_NAME = 'maintenance_task_id'
               AND INDEX_NAME <> 'idx_womt_maintenance_task_id'"
        )->cnt ?? 0);

        if ($idxMaintenanceTaskIdCount > 0 && $maintenanceTaskOtherIndexCount === 0) {
            DB::statement('ALTER TABLE work_order_maintenance_tasks ADD INDEX idx_womt_maintenance_task_id_fk (maintenance_task_id)');
        }

        // MySQL can still block dropping the index if the FK is bound to it.
        // Drop the FK constraint(s) first, then drop the index, and re-add the FK(s) after.
        $maintenanceTaskFks = DB::select(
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
               AND kcu.TABLE_NAME = 'work_order_maintenance_tasks'
               AND kcu.COLUMN_NAME = 'maintenance_task_id'"
        );

        $droppedMaintenanceTaskFks = false;
        if ($idxMaintenanceTaskIdCount > 0 && count($maintenanceTaskFks) > 0) {
            foreach ($maintenanceTaskFks as $fk) {
                DB::statement('ALTER TABLE work_order_maintenance_tasks DROP FOREIGN KEY `' . $fk->constraint_name . '`');
            }
            $droppedMaintenanceTaskFks = true;
        }

        $idxCompletedByCount = (int) (DB::selectOne(
            "SELECT COUNT(*) AS cnt
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'work_order_maintenance_tasks'
               AND INDEX_NAME = 'idx_womt_completed_by'"
        )->cnt ?? 0);
        $completedByOtherIndexCount = (int) (DB::selectOne(
            "SELECT COUNT(*) AS cnt
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'work_order_maintenance_tasks'
               AND COLUMN_NAME = 'completed_by'
               AND INDEX_NAME <> 'idx_womt_completed_by'"
        )->cnt ?? 0);

        if ($idxCompletedByCount > 0 && $completedByOtherIndexCount === 0) {
            DB::statement('ALTER TABLE work_order_maintenance_tasks ADD INDEX idx_womt_completed_by_fk (completed_by)');
        }

        Schema::table('work_order_maintenance_tasks', function (Blueprint $table) use ($idxWorkOrderIdCount, $idxMaintenanceTaskIdCount, $idxCompletedByCount) {
            if ($idxWorkOrderIdCount > 0) {
                $table->dropIndex('idx_womt_work_order_id');
            }
            if ($idxMaintenanceTaskIdCount > 0) {
                $table->dropIndex('idx_womt_maintenance_task_id');
            }
            if (DB::selectOne(
                "SELECT COUNT(*) AS cnt
                 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'work_order_maintenance_tasks'
                   AND INDEX_NAME = 'idx_womt_completed'"
            )->cnt ?? 0) {
                $table->dropIndex('idx_womt_completed');
            }
            if ($idxCompletedByCount > 0) {
                $table->dropIndex('idx_womt_completed_by');
            }
            if (DB::selectOne(
                "SELECT COUNT(*) AS cnt
                 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'work_order_maintenance_tasks'
                   AND INDEX_NAME = 'idx_womt_wo_completed'"
            )->cnt ?? 0) {
                $table->dropIndex('idx_womt_wo_completed');
            }
            if (DB::selectOne(
                "SELECT COUNT(*) AS cnt
                 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'work_order_maintenance_tasks'
                   AND INDEX_NAME = 'idx_womt_completed_at'"
            )->cnt ?? 0) {
                $table->dropIndex('idx_womt_completed_at');
            }
        });

        if ($droppedMaintenanceTaskFks) {
            foreach ($maintenanceTaskFks as $fk) {
                DB::statement(
                    'ALTER TABLE work_order_maintenance_tasks ADD CONSTRAINT `' . $fk->constraint_name . '` ' .
                    'FOREIGN KEY (maintenance_task_id) REFERENCES `' . $fk->referenced_table_name . '`(`' . $fk->referenced_column_name . '`) ' .
                    'ON DELETE ' . $fk->delete_rule . ' ON UPDATE ' . ($fk->update_rule ?? 'RESTRICT')
                );
            }
        }
    }
};
