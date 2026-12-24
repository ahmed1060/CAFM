<?php

namespace App\Exports;

use App\Enums\FrequencyEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\SparePartClassEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use Illuminate\Database\Eloquent\Builder;

class OpenPpmDataExport
{
    /**
     * Stream Open PPMs into an XLSX file with constant memory (chunked DB + streaming writer).
     *
     * Sheets:
     * - Open PPMs: one row per work order (includes Has Spare Parts / Count)
     * - Spare Parts: one row per spare part linked to exported open PPMs
     *   (omitted when filtering without spare parts and none exist)
     *
     * @param  Builder<\App\Models\WorkOrder>  $query
     * @param  resource|null  $output  When set, bytes are written immediately (HTTP streamDownload).
     * @param  array<string, mixed>  $options
     * @return array{path: string, rows: int}
     */
    public function buildFromQuery(Builder $query, int $chunkSize = 200, array $options = [], $output = null): array
    {
        $writer = new MultiSheetStreamingXlsxWriter();
        if (is_resource($output)) {
            $writer->bindOutput($output);
        }

        $writer->addSheet('Open PPMs', [
            'ID',
            'WO Number',
            'Plan Number',
            'Plan Name EN',
            'Plan Name AR',
            'Site ID',
            'Site Name EN',
            'Site Name AR',
            'Department',
            'Asset ID',
            'Asset Name EN',
            'Asset Name AR',
            'Service Class (ID)',
            'Service Class',
            'Frequency (ID)',
            'Frequency',
            'Status (ID)',
            'Status',
            'Schedule Status',
            'Is Overdue',
            'Can Assign',
            'PPM Due Date',
            'Assignment Expires At',
            'Target Resolution At',
            'Assigned To',
            'Description',
            'Has Spare Parts',
            'Spare Parts Count',
            'Opened At',
            'Completed At',
            'Closed At',
        ]);

        $statusLabels = WorkOrderStatusEnum::labels();
        $frequencyLabels = FrequencyEnum::labels();
        $serviceClassLabels = ServiceClassEnum::labels();
        $rows = 0;
        /** @var list<int> $workOrderIdsWithSpareParts */
        $workOrderIdsWithSpareParts = [];
        /** @var array<int, string> $woNumbersById */
        $woNumbersById = [];

        $exportQuery = (clone $query)->select([
            'id',
            'wo_number',
            'site_id',
            'department_id',
            'asset_id',
            'ppm_plan_id',
            'work_order_type',
            'status',
            'description',
            'ppm_due_date',
            'assignment_expires_at',
            'target_resolution_at',
            'created_at',
            'completed_at',
            'closed_at',
            'assigned_to',
        ]);

        $exportQuery
            ->with([
                'ppmPlan' => fn ($q) => $q->withTrashed()->select('id', 'plan_number', 'name', 'frequency', 'service_class'),
                'asset:id,name,serial_number',
                'site:id,name,site_code',
                'department' => fn ($q) => $q->withTrashed()->select('id', 'name', 'service_class'),
                'assignedTo:id,first_name,middle_name,last_name',
            ])
            ->withCount('workOrderSpareParts')
            ->orderBy('id')
            ->chunkById(max(100, $chunkSize), function ($workOrders) use (
                $writer,
                &$rows,
                &$workOrderIdsWithSpareParts,
                &$woNumbersById,
                $statusLabels,
                $frequencyLabels,
                $serviceClassLabels
            ) {
                foreach ($workOrders as $workOrder) {
                    /** @var WorkOrder $workOrder */
                    $spareCount = (int) ($workOrder->work_order_spare_parts_count ?? 0);
                    $writer->addRow($this->openPpmRow(
                        $workOrder,
                        $spareCount,
                        $statusLabels,
                        $frequencyLabels,
                        $serviceClassLabels
                    ));
                    $rows++;

                    if ($spareCount > 0) {
                        $workOrderIdsWithSpareParts[] = (int) $workOrder->id;
                        $woNumbersById[(int) $workOrder->id] = (string) $workOrder->wo_number;
                    }
                }

                unset($workOrders);
                if (function_exists('gc_collect_cycles')) {
                    gc_collect_cycles();
                }
            }, 'id');

        if ($this->shouldAddSparePartsSheet($options, $workOrderIdsWithSpareParts)) {
            $writer->addSheet('Spare Parts', [
                'WO ID',
                'WO Number',
                'Spare Part ID',
                'Part Name',
                'Quantity',
                'PO Number',
                'Spare Asset ID',
                'Spare Asset Serial',
                'Spare Asset Name EN',
                'Spare Asset Name AR',
                'Created At',
                'Status',
            ]);

            foreach (array_chunk($workOrderIdsWithSpareParts, 500) as $idChunk) {
                WorkOrderPart::query()
                    ->live()
                    ->whereIn('work_order_id', $idChunk)
                    ->with('asset:id,name,serial_number')
                    ->orderBy('work_order_id')
                    ->orderBy('id')
                    ->get()
                    ->each(function (WorkOrderPart $part) use ($writer, $woNumbersById) {
                        $writer->addRow($this->sparePartRow(
                            (int) $part->work_order_id,
                            $woNumbersById[(int) $part->work_order_id] ?? '',
                            $part
                        ));
                    });
            }
        }

        if (is_resource($output)) {
            $writer->finishOutput();

            return ['path' => '', 'rows' => $rows];
        }

        $dir = storage_path('app/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $path = $dir . DIRECTORY_SEPARATOR . 'open_ppms_' . uniqid('', true) . '.xlsx';
        $writer->closeAndSave($path);

        return ['path' => $path, 'rows' => $rows];
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  list<int>  $workOrderIdsWithSpareParts
     */
    private function shouldAddSparePartsSheet(array $options, array $workOrderIdsWithSpareParts): bool
    {
        $class = $options['spare_part_class'] ?? null;
        if ($class !== null && $class !== '' && (int) $class === SparePartClassEnum::WITHOUT) {
            return false;
        }

        if ($class !== null && $class !== '' && (int) $class === SparePartClassEnum::WITH) {
            return true;
        }

        return $workOrderIdsWithSpareParts !== [];
    }

    /**
     * @param  array<int, string>  $statusLabels
     * @param  array<int, string>  $frequencyLabels
     * @param  array<int, string>  $serviceClassLabels
     * @return array<int, mixed>
     */
    private function openPpmRow(
        WorkOrder $workOrder,
        int $spareCount,
        array $statusLabels,
        array $frequencyLabels,
        array $serviceClassLabels
    ): array {
        $plan = $workOrder->relationLoaded('ppmPlan') ? $workOrder->ppmPlan : null;
        $site = $workOrder->relationLoaded('site') ? $workOrder->site : null;
        $asset = $workOrder->relationLoaded('asset') ? $workOrder->asset : null;
        $assignedTo = $workOrder->relationLoaded('assignedTo') ? $workOrder->assignedTo : null;

        $planName = $plan ? $this->translations($plan->getTranslations('name')) : ['en' => '', 'ar' => ''];
        $siteName = $site ? $this->translations($site->getTranslations('name')) : ['en' => '', 'ar' => ''];
        $assetName = $asset ? $this->translations($asset->getTranslations('name')) : ['en' => '', 'ar' => ''];

        $status = (int) ($workOrder->status ?? 0);
        $frequency = (int) ($plan?->frequency ?? 0);
        $serviceClass = (int) ($plan?->service_class ?? $workOrder->department?->service_class ?? 0);

        return [
            $workOrder->id,
            (string) $workOrder->wo_number,
            (string) ($plan?->plan_number ?? ''),
            $planName['en'],
            $planName['ar'],
            $workOrder->site_id,
            $siteName['en'],
            $siteName['ar'],
            $workOrder->relationLoaded('department') ? ($workOrder->department?->getTranslation('name', 'en') ?? '') : '',
            $workOrder->asset_id,
            $assetName['en'],
            $assetName['ar'],
            $serviceClass ?: null,
            $serviceClassLabels[$serviceClass] ?? '',
            $frequency ?: null,
            $frequencyLabels[$frequency] ?? '',
            $status ?: null,
            $statusLabels[$status] ?? '',
            (string) ($workOrder->ppmScheduleStatus() ?? ''),
            $workOrder->isPpmScheduleOverdue() ? 'Yes' : 'No',
            $workOrder->canAssignPpmTechnician() ? 'Yes' : 'No',
            $workOrder->ppm_due_date?->toDateString(),
            $workOrder->assignment_expires_at?->format('Y-m-d H:i:s'),
            $workOrder->target_resolution_at?->format('Y-m-d H:i:s'),
            $assignedTo?->full_name ?? '',
            (string) ($workOrder->description ?? ''),
            $spareCount > 0 ? 'Yes' : 'No',
            $spareCount,
            $workOrder->created_at?->format('Y-m-d H:i:s'),
            $workOrder->completed_at?->format('Y-m-d H:i:s'),
            $workOrder->closed_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function sparePartRow(int $workOrderId, string $woNumber, WorkOrderPart $part): array
    {
        $partAsset = $part->relationLoaded('asset') ? $part->asset : null;
        $partAssetName = $partAsset
            ? $this->translations($partAsset->getTranslations('name'))
            : ['en' => '', 'ar' => ''];

        return [
            $workOrderId,
            $woNumber,
            $part->id,
            (string) $part->part_name,
            $part->legacyQuantity(),
            (string) ($part->po_number ?? ''),
            $part->asset_id,
            (string) ($partAsset?->serial_number ?? ''),
            $partAssetName['en'],
            $partAssetName['ar'],
            $part->created_at?->format('Y-m-d H:i:s'),
            \App\Enums\WorkOrderPartStatusEnum::label((int) $part->status),
        ];
    }

    /**
     * @param  array<string, mixed>  $translations
     * @return array{en:string, ar:string}
     */
    private function translations(array $translations): array
    {
        return [
            'en' => isset($translations['en']) ? (string) $translations['en'] : '',
            'ar' => isset($translations['ar']) ? (string) $translations['ar'] : '',
        ];
    }
}
