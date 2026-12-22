<?php

namespace App\Http\Requests\Dashboard\Assets;

use App\Enums\MediaTypeEnum;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAssetMediaRequest extends FormRequest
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
            'asset_id' => ['sometimes', 'required', 'integer', ActiveExists::live('assets')],
            'media_type' => ['sometimes', 'required', 'integer', 'in:' . implode(',', MediaTypeEnum::all())],
            'file_url' => ['sometimes', 'required', 'string', 'max:2048'],
            'uploaded_at' => ['nullable', 'date'],
        ];
    }
}
