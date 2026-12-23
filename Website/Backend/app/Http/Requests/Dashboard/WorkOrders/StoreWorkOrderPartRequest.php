<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A part on a work order. Industrial: asset_spare_part_id, a row of the machine's parts list (the
 * service checks it and fills the number and description from the catalog). Facility: free text.
 */
class StoreWorkOrderPartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'used' => ['sometimes', 'boolean'],
            'asset_spare_part_id' => ['nullable', 'integer'],
            'part_number' => ['nullable', 'string', 'max:100'],
            'description' => ['required_without:asset_spare_part_id', 'nullable', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'unit' => ['nullable', 'string', 'max:20'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'estimated_delivery' => ['nullable', 'string', 'max:255'],
            'po_number' => ['nullable', 'string', 'max:255'],
            'asset_id' => ['nullable', 'integer'],
        ];
    }
}
