<?php

namespace App\Http\Requests\Dashboard\ProductionLines;

use Illuminate\Foundation\Http\FormRequest;

/**
 * V7 / CAFM Industrial (S1). Site and code uniqueness are checked in the controller once the site is known.
 */
class StoreProductionLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'site_id' => [
                \Illuminate\Validation\Rule::requiredIf(fn () => $this->user()?->isSuperAdmin()),
                'nullable',
                'integer',
                'exists:sites,id',
            ],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
