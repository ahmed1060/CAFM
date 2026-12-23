<?php

namespace App\Http\Requests\Dashboard\SpareParts;

use Illuminate\Foundation\Http\FormRequest;

class PartsFileSheetsRequest extends FormRequest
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
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ];
    }
}
