<?php

namespace App\Http\Requests\Dashboard\WorkPermits;

use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;

class AttachAssetsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'asset_ids' => ['required', 'array', 'min:1'],
            'asset_ids.*' => ['required', 'integer', ActiveExists::live('assets')],
        ];
    }
}
