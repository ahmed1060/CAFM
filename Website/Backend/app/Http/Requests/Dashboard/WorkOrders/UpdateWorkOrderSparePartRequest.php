<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkOrderSparePartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'part_name' => ['sometimes', 'required', 'string', 'max:255'],
            'quantity' => ['sometimes', 'required', 'integer', 'min:1'],
            'po_number' => ['nullable', 'string', 'max:255'],
        ];
    }
}
