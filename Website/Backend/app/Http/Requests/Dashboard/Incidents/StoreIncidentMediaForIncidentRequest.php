<?php

namespace App\Http\Requests\Dashboard\Incidents;

use Illuminate\Foundation\Http\FormRequest;

class StoreIncidentMediaForIncidentRequest extends FormRequest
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
            'media' => ['required', 'array', 'min:1'],
            'media.*' => ['string', 'max:2048'],
        ];
    }
}
