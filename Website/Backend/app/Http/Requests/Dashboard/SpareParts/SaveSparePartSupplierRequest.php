<?php

namespace App\Http\Requests\Dashboard\SpareParts;

use Illuminate\Foundation\Http\FormRequest;

class SaveSparePartSupplierRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'supplier_part_number' => ['nullable', 'string', 'max:100'],
            'lead_time' => ['nullable', 'string', 'max:50'],
            'is_preferred' => ['sometimes', 'boolean'],
        ];
    }
}
