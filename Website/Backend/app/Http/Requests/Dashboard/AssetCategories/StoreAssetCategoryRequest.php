<?php

namespace App\Http\Requests\Dashboard\AssetCategories;

use App\Enums\AssetCategoryLevelEnum;
use App\Support\ActiveExists;
use App\Support\AssetCategoryHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAssetCategoryRequest extends FormRequest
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
            'parent_id' => ['nullable', 'integer', ActiveExists::live('asset_categories')],
            'level' => ['required', 'integer', Rule::in(AssetCategoryLevelEnum::all())],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * P1-33 (INT-03): the level fits the parent.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $parentId = $this->input('parent_id') !== null ? (int) $this->input('parent_id') : null;
            foreach (AssetCategoryHierarchy::placementProblems(null, $parentId, (int) $this->input('level')) as $field => $message) {
                $validator->errors()->add($field, $message);
            }
        });
    }
}
