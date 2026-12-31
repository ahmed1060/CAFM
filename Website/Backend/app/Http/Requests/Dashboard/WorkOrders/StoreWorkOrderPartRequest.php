<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use Illuminate\Foundation\Http\FormRequest;

/** A part on a work order, in the user's own words. */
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
            'part_number' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'unit' => ['nullable', 'string', 'max:20'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'estimated_delivery' => ['nullable', 'string', 'max:255'],
            'po_number' => ['nullable', 'string', 'max:255'],
        ];
    }
}
