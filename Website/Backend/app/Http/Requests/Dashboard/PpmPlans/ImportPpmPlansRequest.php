<?php

namespace App\Http\Requests\Dashboard\PpmPlans;

use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;

class ImportPpmPlansRequest extends FormRequest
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
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'site_id' => ['required', 'integer', ActiveExists::live('sites')],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Please upload an Excel file.',
            'file.mimes' => 'The file must be an Excel file (.xlsx or .xls).',
            'file.max' => 'The file may not be greater than 10 MB.',
            'site_id.required' => 'Site is required when importing PPM plans.',
        ];
    }
}
