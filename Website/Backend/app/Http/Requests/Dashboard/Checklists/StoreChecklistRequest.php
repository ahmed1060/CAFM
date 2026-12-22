<?php

namespace App\Http\Requests\Dashboard\Checklists;

use App\Enums\FrequencyEnum;
use App\Http\Requests\Concerns\ChecksCategoryChain;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreChecklistRequest extends FormRequest
{
    use ChecksCategoryChain;

    protected function prepareForValidation(): void
    {
        if ($this->has('asset_type_id') && ! $this->has('type_id')) {
            $this->merge(['type_id' => $this->input('asset_type_id')]);
        }
    }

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
            'category_id' => [
                'nullable',
                'integer',
                ActiveExists::live('asset_categories'),
            ],
            'asset_id' => [
                'nullable',
                'integer',
                ActiveExists::live('assets'),
            ],
            'site_id' => ['nullable', 'integer', ActiveExists::live('sites')],
            // P1-33: a category checklist can be offered at one or more sites.
            'site_ids' => ['sometimes', 'array', 'min:1'],
            'site_ids.*' => ['integer', 'distinct', ActiveExists::live('sites')],
            'sub_category_id' => [
                'nullable',
                'integer',
                ActiveExists::live('asset_categories'),
            ],
            'type_id' => [
                'nullable',
                'integer',
                ActiveExists::live('asset_categories'),
            ],
            'asset_type_id' => [
                'nullable',
                'integer',
                ActiveExists::live('asset_categories'),
            ],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'frequency' => ['required', 'integer', Rule::in(FrequencyEnum::all())],
            'duration' => ['nullable', 'string', 'max:255'],
            'safety_notes' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'required_tools' => ['nullable', 'array'],
            'required_tools.*' => ['string', 'max:255'],
            'maintenance_tasks' => ['nullable', 'array'],
            'maintenance_tasks.*.name' => ['required', 'array'],
            'maintenance_tasks.*.name.en' => ['required', 'string', 'max:255'],
            'maintenance_tasks.*.name.ar' => ['required', 'string', 'max:255'],
            'maintenance_tasks.*.description' => ['nullable', 'string'],
            'maintenance_tasks.*.required' => ['required', 'boolean'],
            'maintenance_tasks.*.order' => ['required', 'integer', 'min:1'],
            'maintenance_tasks.*.task_group_id' => ['nullable', 'integer', ActiveExists::live('checklist_task_groups')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $filledCategoryFields = $this->filledCategoryFields();
            $hasAsset = $this->filled('asset_id');

            if (count($filledCategoryFields) === 0 && ! $hasAsset) {
                $validator->errors()->add('category_id', 'One of category_id, sub_category_id, type_id, asset_type_id, or asset_id is required.');
            }

            if (count($filledCategoryFields) > 0 && $hasAsset) {
                $validator->errors()->add('asset_id', 'Use either a category or asset_id, not both.');
            }

            if (count($filledCategoryFields) > 0 && $validator->errors()->isEmpty()) {
                $this->addCategoryChainErrors($validator);
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function validated($key = null, $default = null): mixed
    {
        $validated = parent::validated($key, $default);

        if ($key !== null) {
            return $validated;
        }

        $categoryId = $validated['type_id']
            ?? $validated['asset_type_id']
            ?? $validated['sub_category_id']
            ?? $validated['category_id']
            ?? null;

        unset($validated['sub_category_id'], $validated['type_id'], $validated['asset_type_id']);

        if ($categoryId !== null) {
            $validated['category_id'] = $categoryId;
        }

        return $validated;
    }

    /**
     * @return array<int, string>
     */
    private function filledCategoryFields(): array
    {
        $fields = ['category_id', 'sub_category_id', 'type_id', 'asset_type_id'];

        return array_values(array_filter($fields, function (string $field): bool {
            $value = $this->input($field);

            if ($value === null) {
                return false;
            }

            if (is_string($value) && trim($value) === '') {
                return false;
            }

            return true;
        }));
    }
}
