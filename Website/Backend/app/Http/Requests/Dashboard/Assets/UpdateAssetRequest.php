<?php

namespace App\Http\Requests\Dashboard\Assets;

use App\Enums\AssetCriticalityEnum;
use App\Enums\AssetDomainEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\MediaTypeEnum;
use App\Enums\ServiceClassEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetRequest extends FormRequest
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
        $assetId = $this->route('asset') ?? $this->route('id');

        return [
            'serial_number' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('assets', 'serial_number')->ignore($assetId)],
            'name' => ['sometimes', 'required', 'array'],
            'name.en' => ['required_with:name', 'string', 'max:255'],
            'name.ar' => ['required_with:name', 'string', 'max:255'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:asset_categories,id'],
            'service_class' => ['sometimes', 'nullable', 'integer', Rule::in(ServiceClassEnum::all())],
            'sub_category_id' => ['sometimes', 'nullable', 'integer', 'exists:asset_categories,id'],
            'type_id' => ['sometimes', 'nullable', 'integer', 'exists:asset_categories,id'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'site_id' => ['sometimes', 'required', 'integer', 'exists:sites,id'],
            'location_details' => ['nullable', 'string', 'max:255'],
            'qr_code_url' => ['nullable', 'string', 'max:255'],
            'installation_date' => ['nullable', 'date'],
            'warranty_expiry' => ['nullable', 'date'],
            'last_maintenance_date' => ['nullable', 'date'],
            'next_maintenance_date' => ['nullable', 'date'],
            'specifications' => ['nullable', 'array'],
            'status' => ['nullable', 'integer', 'in:' . implode(',', \App\Enums\AssetStatusEnum::all())],
            // V7 / CAFM Industrial (S1). Structural checks (same site, parent level, ...) are in
            // App\Services\Industrial\IndustrialAssetGuard, run by the controller once the site is known.
            'asset_domain' => ['sometimes', 'required', 'integer', Rule::in(AssetDomainEnum::all())],
            'parent_id' => ['nullable', 'integer', Rule::exists('assets', 'id')->whereNull('deleted_at')],
            'industrial_level' => ['nullable', 'integer', Rule::in(IndustrialLevelEnum::all())],
            'production_line_id' => ['nullable', 'integer', Rule::exists('production_lines', 'id')->whereNull('deleted_at')],
            'line_area' => ['nullable', 'string', 'max:100'],
            'line_position' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'criticality' => ['nullable', 'string', Rule::in(AssetCriticalityEnum::all())],
            // Optional media to append while editing the asset
            'media' => ['sometimes', 'array', 'min:1'],
            'media.*.media_type' => ['nullable', 'integer', 'in:' . implode(',', MediaTypeEnum::all())],
            'media.*.file_url' => ['required_with:media', 'string', 'max:2048'],
            'media.*.uploaded_at' => ['nullable', 'date'],
        ];
    }
}
