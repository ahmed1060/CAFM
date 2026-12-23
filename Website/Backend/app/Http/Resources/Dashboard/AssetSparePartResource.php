<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * V7 parts catalog: one part at one place on a machine (or its unit or component), with the part's
 * stock at the machine's site and its suppliers. A null stock value means unknown, not zero.
 */
class AssetSparePartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $part = $this->sparePart;
        $stock = $part?->relationLoaded('stocks') ? $part->stocks->first() : null;

        return [
            'id' => $this->id,
            'asset_id' => $this->asset_id,
            'asset' => $this->whenLoaded('asset', fn () => $this->asset ? [
                'id' => $this->asset->id,
                'name' => $this->asset->getTranslations('name'),
                'serial_number' => $this->asset->serial_number,
                'industrial_level' => $this->asset->industrial_level,
            ] : null),
            'spare_part_id' => $this->spare_part_id,
            'maker' => $part?->maker,
            'part_number' => $part?->part_number,
            'description' => $part?->description,
            'description_original' => $part?->description_original,
            'category' => $part?->category,
            'spare_class' => $part?->spare_class,
            'failure_characteristic' => $part?->failure_characteristic,
            'rated_life' => $part?->rated_life,
            'assembly_no' => $this->assembly_no,
            'assembly_group' => $this->assembly_group,
            'position' => $this->position,
            'quantity' => $this->quantity,
            'unit' => $this->unit ?: $part?->unit,
            'is_critical' => (bool) $this->is_critical,
            'electrical_tag' => $this->electrical_tag,
            'process_unit' => $this->process_unit,
            'source_document' => $this->source_document,
            'source_page' => $this->source_page,
            'note' => $this->note,
            'stock' => [
                'quantity_on_hand' => $stock?->quantity_on_hand !== null ? (float) $stock->quantity_on_hand : null,
                'min_stock' => $stock?->min_stock !== null ? (float) $stock->min_stock : null,
                'below_min' => $stock?->isBelowMinimum() ?? false,
                'is_test_data' => (bool) ($stock?->is_test_data ?? false),
            ],
            'suppliers' => $part?->relationLoaded('supplierLinks')
                ? $part->supplierLinks->map(fn ($link) => [
                    'id' => $link->supplier_id,
                    'name' => $link->supplier?->name,
                    'supplier_part_number' => $link->supplier_part_number,
                    'lead_time' => $link->lead_time,
                    'is_preferred' => (bool) $link->is_preferred,
                    'is_test_data' => (bool) $link->is_test_data,
                ])->values()
                : [],
        ];
    }
}
