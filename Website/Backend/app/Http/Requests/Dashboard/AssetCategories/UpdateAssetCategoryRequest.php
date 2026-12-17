<?php

namespace App\Http\Requests\Dashboard\AssetCategories;

use App\Enums\AssetCategoryLevelEnum;
use App\Models\AssetCategory;
use App\Support\ActiveExists;
use App\Support\AssetCategoryHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAssetCategoryRequest extends FormRequest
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
            'level' => ['sometimes', 'integer', Rule::in(AssetCategoryLevelEnum::all())],
            'name' => ['sometimes', 'required', 'array'],
            'name.en' => ['required_with:name', 'string', 'max:255'],
            'name.ar' => ['required_with:name', 'string', 'max:255'],
        ];
    }

    /**
     * P1-33 (INT-03): no loops, and the level fits the parent.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $category = AssetCategory::query()->find($this->route('asset_category') ?? $this->route('id'));
            if ($category === null) {
                return;
            }

            $parentId = $this->exists('parent_id')
                ? ($this->input('parent_id') !== null ? (int) $this->input('parent_id') : null)
                : ($category->parent_id !== null ? (int) $category->parent_id : null);
            $level = $this->exists('level')
                ? (int) $this->input('level')
                : ($category->level !== null ? (int) $category->level : null);

            if (! $this->exists('parent_id') && ! $this->exists('level')) {
                return;
            }

            foreach (AssetCategoryHierarchy::placementProblems($category, $parentId, $level) as $field => $message) {
                $validator->errors()->add($field, $message);
            }
        });
    }
}
