<?php

namespace App\Console\Commands;

use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Illuminate\Console\Command;

class BackfillPpmDueByToStartOfDayMinute extends Command
{
    protected $signature = 'ppm:backfill-due-by-1201
                            {--chunk=500 : Chunk size}
                            {--dry-run : Preview changes without writing}
                            {--include-completed : Also update completed/closed PPM work orders}';

    protected $description = 'Backfill open PPM due-by times from 23:59 (end of day) to 00:01 AM on the same date.';

    public function handle(): int
    {
        $chunk = max(1, (int) $this->option('chunk'));
        $dryRun = (bool) $this->option('dry-run');
        $includeCompleted = (bool) $this->option('include-completed');

        $query = WorkOrder::query()
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id')
            ->where(function ($q) {
                $q->where(function ($inner) {
                    $inner->whereNotNull('target_resolution_at')
                        ->whereTime('target_resolution_at', '>=', '23:00:00');
                })->orWhere(function ($inner) {
                    $inner->whereNotNull('assignment_expires_at')
                        ->whereTime('assignment_expires_at', '>=', '23:00:00');
                });
            });

        if (! $includeCompleted) {
            $query->whereNull('completed_at')
                ->where('status', '!=', WorkOrderStatusEnum::CLOSED);
        }

        $total = (clone $query)->count();
        if ($total === 0) {
            $this->info('No PPM work orders need due-by backfill.');

            return self::SUCCESS;
        }

        $this->info(
            "Found {$total} PPM work order(s) to backfill"
            .' (chunk='.$chunk
            .', dry-run='.($dryRun ? 'true' : 'false')
            .', include-completed='.($includeCompleted ? 'true' : 'false').')'
        );

        $updatedRows = 0;
        $updatedFields = 0;

        $query->orderBy('id')->chunkById($chunk, function ($rows) use (&$updatedRows, &$updatedFields, $dryRun) {
            foreach ($rows as $workOrder) {
                /** @var WorkOrder $workOrder */
                $changes = [];

                if ($this->isEndOfDayTimestamp($workOrder->target_resolution_at)) {
                    $changes['target_resolution_at'] = $this->toTwelveOhOne($workOrder->target_resolution_at);
                }

                if ($this->isEndOfDayTimestamp($workOrder->assignment_expires_at)) {
                    $changes['assignment_expires_at'] = $this->toTwelveOhOne($workOrder->assignment_expires_at);
                }

                if ($changes === []) {
                    continue;
                }

                $this->line(sprintf(
                    'WO #%d %s | target_resolution_at: %s → %s | assignment_expires_at: %s → %s',
                    $workOrder->id,
                    $workOrder->wo_number,
                    $workOrder->target_resolution_at?->toDateTimeString() ?? 'null',
                    isset($changes['target_resolution_at'])
                        ? $changes['target_resolution_at']->toDateTimeString()
                        : '(unchanged)',
                    $workOrder->assignment_expires_at?->toDateTimeString() ?? 'null',
                    isset($changes['assignment_expires_at'])
                        ? $changes['assignment_expires_at']->toDateTimeString()
                        : '(unchanged)',
                ));

                if (! $dryRun) {
                    $workOrder->update($changes);
                }

                $updatedRows++;
                $updatedFields += count($changes);
            }
        });

        $prefix = $dryRun ? 'Would update' : 'Updated';
        $this->info("{$prefix} {$updatedRows} work order(s), {$updatedFields} field(s).");

        return self::SUCCESS;
    }

    private function isEndOfDayTimestamp(?Carbon $value): bool
    {
        if ($value === null) {
            return false;
        }

        return (int) $value->format('H') >= 23;
    }

    private function toTwelveOhOne(Carbon $value): Carbon
    {
        return $value->copy()->startOfDay()->addMinute();
    }
}
