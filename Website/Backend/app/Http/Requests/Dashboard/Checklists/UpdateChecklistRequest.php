<?php

namespace App\Http\Requests\Dashboard\Checklists;

use App\Enums\FrequencyEnum;
use App\Models\MaintenanceTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateChecklistRequest extends FormRequest
{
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
                'exists:asset_categories,id',
            ],
            'asset_id' => [
                'nullable',
                'integer',
                'exists:assets,id',
            ],
            'site_id' => ['sometimes', 'nullable', 'integer', 'exists:sites,id'],
            'sub_category_id' => [
                'nullable',
                'integer',
                'exists:asset_categories,id',
            ],
            'type_id' => [
                'nullable',
                'integer',
                'exists:asset_categories,id',
            ],
            'asset_type_id' => [
                'nullable',
                'integer',
                'exists:asset_categories,id',
            ],
            'name' => ['sometimes', 'required', 'array'],
            'name.en' => ['required_with:name', 'string', 'max:255'],
            'name.ar' => ['required_with:name', 'string', 'max:255'],
            'frequency' => ['sometimes', 'required', 'integer', Rule::in(FrequencyEnum::all())],
            'duration' => ['nullable', 'string', 'max:255'],
            'safety_notes' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'required_tools' => ['nullable', 'array'],
            'required_tools.*' => ['string', 'max:255'],
            'maintenance_tasks' => ['sometimes', 'array'],
            'maintenance_tasks.*.id' => ['nullable', 'integer', 'exists:maintenance_tasks,id'],
            'maintenance_tasks.*.name' => ['required', 'array'],
            'maintenance_tasks.*.name.en' => ['required', 'string', 'max:255'],
            'maintenance_tasks.*.name.ar' => ['required', 'string', 'max:255'],
            'maintenance_tasks.*.description' => ['nullable', 'string'],
            'maintenance_tasks.*.required' => ['required', 'boolean'],
            'maintenance_tasks.*.order' => ['required', 'integer', 'min:1'],
            'maintenance_tasks.*.task_group_id' => ['nullable', 'integer', 'exists:checklist_task_groups,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $filledCategoryFields = $this->filledCategoryFields();
            $hasAsset = $this->filled('asset_id');

            if (count($filledCategoryFields) > 0 && $hasAsset) {
                $validator->errors()->add('asset_id', 'Use either a category or asset_id, not both.');
            }

            $checklistId = $this->route('checklist') ?? $this->route('id');
            $tasks = $this->input('maintenance_tasks');

            if (! is_array($tasks) || $checklistId === null) {
                return;
            }

            $ids = [];
            foreach ($tasks as $task) {
                if (! is_array($task)) {
                    continue;
                }
                if (isset($task['id'])) {
                    $ids[] = (int) $task['id'];
                }
            }

            if ($ids !== []) {
                $count = MaintenanceTask::query()
                    ->where('checklist_id', (int) $checklistId)
                    ->whereIn('id', $ids)
                    ->count();

                if ($count !== count(array_unique($ids))) {
                    $validator->errors()->add('maintenance_tasks', 'One or more maintenance tasks do not belong to this checklist.');
                }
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

        return $this->normalizeCategoryFields($validated);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizeCategoryFields(array $validated): array
    {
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
