<?php

namespace App\Http\Requests\Dashboard\Assets;

use App\Enums\AssetCriticalityEnum;
use App\Enums\AssetDomainEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\MediaTypeEnum;
use App\Enums\ServiceClassEnum;
use App\Http\Requests\Concerns\ChecksCategoryChain;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAssetRequest extends FormRequest
{
    use ChecksCategoryChain;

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
            'serial_number' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('assets', 'serial_number')->ignore($assetId)->whereNull('deleted_at')],
            // V7 parts catalog: the Asset ID, Industrial only, unique per site (checked in AssetService).
            'asset_code' => ['nullable', 'string', 'max:100'],
            'name' => ['sometimes', 'required', 'array'],
            'name.en' => ['required_with:name', 'string', 'max:255'],
            'name.ar' => ['required_with:name', 'string', 'max:255'],
            'category_id' => ['sometimes', 'nullable', 'integer', ActiveExists::live('asset_categories')],
            'service_class' => ['sometimes', 'nullable', 'integer', Rule::in(ServiceClassEnum::all())],
            'sub_category_id' => ['sometimes', 'nullable', 'integer', ActiveExists::live('asset_categories')],
            'type_id' => ['sometimes', 'nullable', 'integer', ActiveExists::live('asset_categories')],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            // P1-34 (INT-12, owner 17 Dec): an asset never moves to another site. The edit form
            // may send the same site.
            'site_id' => ['sometimes', 'required', 'integer', ActiveExists::live('sites'), function (string $attribute, mixed $value, \Closure $fail) use ($assetId): void {
                $currentSiteId = \App\Models\Asset::query()->whereKey($assetId)->value('site_id');
                if ($currentSiteId !== null && (int) $value !== (int) $currentSiteId) {
                    $fail('An asset stays at its site and can\'t be moved to another site.');
                }
            }],
            'location_details' => ['nullable', 'string', 'max:255'],
            'qr_code_url' => ['nullable', 'string', 'max:255'],
            'installation_date' => ['nullable', 'date'],
            'warranty_expiry' => ['nullable', 'date'],
            'last_maintenance_date' => ['nullable', 'date'],
            'next_maintenance_date' => ['nullable', 'date'],
            'specifications' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:65535'],
            'status' => ['nullable', 'integer', 'in:' . implode(',', \App\Enums\AssetStatusEnum::all())],
            // V7 / CAFM Industrial (S1). Structural checks (same site, parent level, ...) are in
            // App\Services\Industrial\IndustrialAssetGuard, run by the controller once the site is known.
            'asset_domain' => ['sometimes', 'required', 'integer', Rule::in(AssetDomainEnum::all())],
            'parent_id' => ['nullable', 'integer', ActiveExists::live('assets')],
            'industrial_level' => ['nullable', 'integer', Rule::in(IndustrialLevelEnum::all())],
            'production_line_id' => ['nullable', 'integer', ActiveExists::live('production_lines')],
            'line_area' => ['nullable', 'string', 'max:100'],
            'line_position' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'criticality' => ['nullable', 'string', Rule::in(AssetCriticalityEnum::all())],
            // Optional media to add while editing the asset. Photos the asset already
            // has may be sent back and are not added again (FRM-05).
            'media' => ['sometimes', 'array'],
            'media.*.media_type' => ['nullable', 'integer', 'in:' . implode(',', MediaTypeEnum::all())],
            'media.*.file_url' => ['required_with:media', 'string', 'max:2048'],
            'media.*.uploaded_at' => ['nullable', 'date'],
            'removed_media_ids' => ['sometimes', 'array'],
            'removed_media_ids.*' => ['integer'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isEmpty()) {
                $this->addCategoryChainErrors($validator);
            }
        });
    }
}
