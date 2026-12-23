<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkOrderTaskRequest extends FormRequest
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
            // FRM-13: notes are kept unless the client sends the key.
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
