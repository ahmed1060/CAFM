<?php

namespace App\Exports;

use App\Enums\AssetStatusEnum;
use App\Models\Asset;

class AssetDataExport
{
    /** Rows written by the last build(), header not counted. */
    public int $rowsWritten = 0;

    /**
     * @param  iterable<int, Asset>  $assets
     */
    public function build(iterable $assets): string
    {
        // P1-39 (PERF-09): rows stream to disk, so a large export no longer sits in memory.
        $writer = new StreamingXlsxWriter('Assets');
        $this->rowsWritten = 0;

        $headers = [
            'ID',
            'Serial Number',
            'Name (EN)',
            'Name (AR)',
            'Category ID',
            'Category (EN path)',
            'Manufacturer',
            'Model',
            'Site ID',
            'Site Code',
            'Site Name (EN)',
            'Company ID',
            'Company Name',
            'Location Details',
            'Installation Date',
            'Warranty Expiry',
            'Last Maintenance',
            'Next Maintenance',
            'Status (ID)',
            'Status',
            'Created At',
            'Updated At',
        ];

        $writer->addRow($headers);
        foreach ($assets as $asset) {
            $writer->addRow(array_map([SpreadsheetCellValue::class, 'forExport'], $this->rowFromAsset($asset)));
            $this->rowsWritten++;
        }

        return $writer->closeAndSave(storage_path('app/temp/assets_data_export_' . uniqid('', true) . '.xlsx'));
    }

    /**
     * @return array<int, mixed>
     */
    private function rowFromAsset(Asset $asset): array
    {
        $statusLabels = AssetStatusEnum::labels();
        $status = $asset->status;

        $site = $asset->relationLoaded('site') ? $asset->site : null;
        $company = $site && $site->relationLoaded('company') ? $site->company : null;

        return [
            $asset->id,
            $asset->serial_number,
            $asset->getTranslation('name', 'en', false) ?? '',
            $asset->getTranslation('name', 'ar', false) ?? '',
            $asset->category_id,
            $this->categoryPathEn($asset),
            $asset->manufacturer,
            $asset->model,
            $asset->site_id,
            $site?->site_code,
            $site ? ($site->getTranslation('name', 'en', false) ?? '') : '',
            $company?->id,
            $company?->name,
            $asset->location_details,
            $asset->installation_date?->toDateString(),
            $asset->warranty_expiry?->toDateString(),
            $asset->last_maintenance_date?->toDateString(),
            $asset->next_maintenance_date?->toDateString(),
            $status,
            $status !== null ? ($statusLabels[$status] ?? '') : '',
            $asset->created_at?->format('Y-m-d H:i:s'),
            $asset->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function categoryPathEn(Asset $asset): string
    {
        $category = $asset->relationLoaded('category') ? $asset->category : null;
        if (! $category) {
            return '';
        }

        $parts = [];
        $level = $category->level ?? null;

        if ($level === 3) {
            $type = $category;
            $sub = $type->parent ?? null;
            $root = $sub?->parent ?? null;
            if ($root) {
                $parts[] = $root->getTranslation('name', 'en', false) ?? '';
            }
            if ($sub) {
                $parts[] = $sub->getTranslation('name', 'en', false) ?? '';
            }
            $parts[] = $type->getTranslation('name', 'en', false) ?? '';
        } elseif ($level === 2) {
            $sub = $category;
            $root = $sub->parent ?? null;
            if ($root) {
                $parts[] = $root->getTranslation('name', 'en', false) ?? '';
            }
            $parts[] = $sub->getTranslation('name', 'en', false) ?? '';
        } else {
            $parts[] = $category->getTranslation('name', 'en', false) ?? '';
        }

        return implode(' > ', array_filter($parts, fn ($p) => $p !== null && $p !== ''));
    }
}
