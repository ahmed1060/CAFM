<?php

namespace App\Http\Requests\Dashboard\SpareParts;

/** Field rules shared by the form under the machine (add and change). */
final class SparePartPlaceRules
{
    /**
     * @return array<string, mixed>
     */
    public static function fields(): array
    {
        return [
            'maker' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
            'description_original' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'spare_class' => ['nullable', 'string', 'max:50'],
            'failure_characteristic' => ['nullable', 'string', 'max:100'],
            'rated_life' => ['nullable', 'string', 'max:100'],
            'assembly_no' => ['nullable', 'string', 'max:100'],
            'assembly_group' => ['nullable', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:50'],
            'quantity' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'unit' => ['nullable', 'string', 'max:20'],
            'is_critical' => ['sometimes', 'boolean'],
            'electrical_tag' => ['nullable', 'string', 'max:150'],
            'process_unit' => ['nullable', 'string', 'max:150'],
            'source_document' => ['nullable', 'string', 'max:255'],
            'source_page' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:2000'],
            'quantity_on_hand' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'min_stock' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'stock_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
