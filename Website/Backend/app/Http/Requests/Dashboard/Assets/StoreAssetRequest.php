<?php

namespace App\Http\Requests\Dashboard\Assets;

use App\Enums\MediaTypeEnum;
use App\Enums\ServiceClassEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetRequest extends FormRequest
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
            'serial_number' => ['nullable', 'string', 'max:255', Rule::unique('assets', 'serial_number')->whereNull('deleted_at')],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:asset_categories,id'],
            'service_class' => ['nullable', 'integer', Rule::in(ServiceClassEnum::all())],
            'sub_category_id' => ['nullable', 'integer', 'exists:asset_categories,id'],
            'type_id' => ['nullable', 'integer', 'exists:asset_categories,id'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'site_id' => [
                \Illuminate\Validation\Rule::requiredIf(fn () => $this->user()?->isSuperAdmin()),
                'nullable',
                'integer',
                'exists:sites,id',
            ],
            'location_details' => ['nullable', 'string', 'max:255'],
            'qr_code_url' => ['nullable', 'string', 'max:255'],
            'installation_date' => ['nullable', 'date'],
            'warranty_expiry' => ['nullable', 'date'],
            'last_maintenance_date' => ['nullable', 'date'],
            'next_maintenance_date' => ['nullable', 'date'],
            'specifications' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:65535'],
            'status' => ['nullable', 'integer', 'in:' . implode(',', \App\Enums\AssetStatusEnum::all())],
            // Optional media to create together with the asset
            'media' => ['sometimes', 'array', 'min:1'],
            'media.*.media_type' => ['nullable', 'integer', 'in:' . implode(',', MediaTypeEnum::all())],
            'media.*.file_url' => ['required_with:media', 'string', 'max:2048'],
            'media.*.uploaded_at' => ['nullable', 'date'],
        ];
    }
}
