<?php

namespace App\Console\Commands;

use App\Enums\NotificationReferenceKindEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Notification;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Console\Command;

class BackfillNotificationReferenceKind extends Command
{
    protected $signature = 'notifications:backfill-reference-kind
                            {--chunk=500 : Chunk size}
                            {--dry-run : Do not write changes}';

    protected $description = 'Backfill notifications.reference_kind based on reference_type';

    public function handle(): int
    {
        $chunk = max(1, (int) $this->option('chunk'));
        $dryRun = (bool) $this->option('dry-run');

        $query = Notification::query()
            ->whereNull('reference_kind')
            ->whereNotNull('reference_type');

        $total = (clone $query)->count();
        if ($total === 0) {
            $this->info('No notifications to backfill.');

            return self::SUCCESS;
        }

        $this->info("Backfilling {$total} notifications (chunk={$chunk}, dry-run=" . ($dryRun ? 'true' : 'false') . ')');

        $updated = 0;

        $query->orderBy('id')->chunkById($chunk, function ($rows) use (&$updated, $dryRun) {
            foreach ($rows as $n) {
                /** @var Notification $n */
                $kind = $this->kindFromType($n->reference_type, $n->reference_id ? (int) $n->reference_id : null);
                if ($kind === null) {
                    continue;
                }

                if (! $dryRun) {
                    $n->reference_kind = $kind;
                    $n->save();
                }

                $updated++;
            }
        });

        $this->info("Updated {$updated} notifications.");

        return self::SUCCESS;
    }

    private function kindFromType(?string $referenceType, ?int $referenceId = null): ?string
    {
        if (! $referenceType) {
            return null;
        }

        if ($referenceType === WorkOrder::class) {
            if ($referenceId) {
                $wo = WorkOrder::withTrashed()->select('id', 'work_order_type')->find($referenceId);
                if ($wo) {
                    return $wo->work_order_type === WorkOrderTypeEnum::PPM
                        ? NotificationReferenceKindEnum::OPEN_PPM_WORK_ORDER
                        : NotificationReferenceKindEnum::CORRECTIVE_WORK_ORDER;
                }
            }

            return NotificationReferenceKindEnum::WORK_ORDER;
        }

        return match ($referenceType) {
            Asset::class => NotificationReferenceKindEnum::ASSET,
            Site::class => NotificationReferenceKindEnum::SITE,
            User::class => NotificationReferenceKindEnum::USER,
            default => NotificationReferenceKindEnum::OTHER,
        };
    }
}
