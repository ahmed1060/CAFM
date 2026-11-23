<?php

namespace App\Http\Requests\Dashboard\Assets;

use App\Enums\MediaTypeEnum;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssetMediaForAssetRequest extends FormRequest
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
            'media' => ['required', 'array', 'min:1'],
            'media.*.media_type' => ['nullable', 'integer', 'in:' . implode(',', MediaTypeEnum::all())],
            'media.*.file_url' => ['required', 'string', 'max:2048'],
            'media.*.uploaded_at' => ['nullable', 'date'],
        ];
    }
}
