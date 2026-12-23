<?php

namespace App\Http\Requests\Dashboard\SpareParts;

use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;

class ImportSparePartsRequest extends FormRequest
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
            'site_id' => ['required', 'integer', ActiveExists::live('sites')],
            'critical' => ['sometimes', 'boolean'],
        ];
    }
}
