<?php

namespace App\Http\Requests\Dashboard\Assets;

use App\Enums\MediaTypeEnum;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssetMediaBulkRequest extends FormRequest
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
            'media.*.asset_id' => ['required', 'integer', ActiveExists::live('assets')],
            'media.*.media_type' => ['nullable', 'integer', 'in:' . implode(',', MediaTypeEnum::all())],
            'media.*.file_url' => ['required', 'string', 'max:2048'],
            'media.*.uploaded_at' => ['nullable', 'date'],
        ];
    }
}
